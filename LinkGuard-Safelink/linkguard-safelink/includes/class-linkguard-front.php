<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LinkGuard_Front {

	const TOKEN_TTL = 1800; // seconds a page token stays valid.
	const NEXT_TTL  = 900;  // seconds a "next step" link stays valid.

	private static $active   = false; // true while rendering a real post that carries a valid session token.
	private static $session  = null;
	private static $injected = false;

	public static function base() {
		return sanitize_title( apply_filters( 'linkguard_base', 'go' ) );
	}

	public static function init() {
		add_action( 'init', array( __CLASS__, 'add_rewrite' ) );
		add_action( 'init', array( __CLASS__, 'maybe_flush' ), 20 );
		add_action( 'init', array( __CLASS__, 'maybe_intake' ), 5 );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'route' ), 1 );
		add_filter( 'the_content', array( __CLASS__, 'inject_panels' ), 9999 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer_output' ), 5 );
		add_filter( 'wp_robots', array( __CLASS__, 'robots' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_ajax_nopriv_linkguard_step', array( __CLASS__, 'ajax_step' ) );
		add_action( 'wp_ajax_linkguard_step', array( __CLASS__, 'ajax_step' ) );
		add_shortcode( 'linkguard', array( __CLASS__, 'shortcode' ) );
		add_filter( 'the_content', array( __CLASS__, 'convert_content' ), 20 );
	}

	public static function add_rewrite() {
		add_rewrite_rule( '^' . self::base() . '/([A-Za-z0-9_-]+)/?$', 'index.php?linkguard=$matches[1]', 'top' );
	}

	public static function maybe_flush() {
		LinkGuard_DB::ensure_secret();
		if ( get_option( 'linkguard_rewrite_ver' ) !== LINKGUARD_VERSION ) {
			flush_rewrite_rules();
			update_option( 'linkguard_rewrite_ver', LINKGUARD_VERSION );
		}
	}

	public static function query_vars( $vars ) {
		$vars[] = 'linkguard';
		return $vars;
	}

	public static function short_url( $slug ) {
		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/' . self::base() . '/' . $slug . '/' );
		}
		return add_query_arg( 'linkguard', $slug, home_url( '/' ) );
	}

	/* ---------- Intake: shortener -> ?protected_url=... ---------- */

	public static function sign( $url ) {
		$s = LinkGuard_DB::settings();
		return hash_hmac( 'sha256', $url, (string) $s['intake_secret'] );
	}

	/** Destination used for shortener-return links (the shortener's final page, without data). */
	public static function return_base( $s, $code ) {
		$tpl = (string) $s['return_url'];
		if ( '' === $tpl ) {
			return '';
		}
		return esc_url_raw( str_replace( '{code}', rawurlencode( $code ), $tpl ), array( 'http', 'https' ) );
	}

	/** Final URL back on the shortener, carrying signed proof that every step was completed. */
	public static function return_url( $s, $code, $steps ) {
		$base = self::return_base( $s, $code );
		if ( '' === $base ) {
			return '';
		}
		$payload = $code . '|' . time() . '|' . wp_generate_password( 16, false, false ) . '|' . (int) $steps;
		$b64     = rtrim( strtr( base64_encode( $payload ), '+/', '-_' ), '=' );
		$data    = $b64 . '.' . hash_hmac( 'sha256', $b64, (string) $s['intake_secret'] );
		return add_query_arg( 'data', $data, $base );
	}

	public static function maybe_intake() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$s = LinkGuard_DB::settings();
		if ( empty( $s['intake_enabled'] ) ) {
			return;
		}
		$param    = $s['intake_param'];
		$has_url  = isset( $_GET[ $param ] ) && is_string( $_GET[ $param ] ); // phpcs:ignore WordPress.Security.NonceVerification
		$has_code = isset( $_GET['lg_code'] ) && is_string( $_GET['lg_code'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $has_url && ! $has_code ) {
			return;
		}

		nocache_headers();
		$raw  = $has_url ? trim( wp_unslash( $_GET[ $param ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$code = $has_code ? preg_replace( '/[^A-Za-z0-9_-]/', '', wp_unslash( $_GET['lg_code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $has_code && ( '' === $code || strlen( $code ) > 64 ) ) {
			wp_die( esc_html__( 'Invalid code.', 'linkguard' ), '', array( 'response' => 400 ) );
		}

		$url = '';
		if ( '' !== $raw ) {
			$url  = esc_url_raw( $raw, array( 'http', 'https' ) );
			$host = $url ? strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) : '';
			$own  = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
			if ( '' === $host || $host === $own ) {
				wp_die( esc_html__( 'Invalid destination.', 'linkguard' ), '', array( 'response' => 400 ) );
			}
		}
		if ( '' !== $code ) {
			if ( '' === self::return_base( $s, $code ) ) {
				wp_die( esc_html__( 'Return URL is not configured in LinkGuard settings.', 'linkguard' ), '', array( 'response' => 500 ) );
			}
			if ( '' === $url ) {
				$url = self::return_base( $s, $code );
			}
		}
		if ( '' === $url ) {
			wp_die( esc_html__( 'Invalid destination.', 'linkguard' ), '', array( 'response' => 400 ) );
		}

		// Signed message: "code|url" when a code is sent, otherwise just the url.
		$msg = ( '' !== $code ) ? $code . '|' . $raw : $raw;
		if ( ! empty( $s['intake_require_sig'] ) ) {
			$sig = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( '' === $sig || ! hash_equals( self::sign( $msg ), $sig ) ) {
				wp_die( esc_html__( 'Invalid or missing signature.', 'linkguard' ), '', array( 'response' => 403 ) );
			}
		} else {
			$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
			$key = 'lg_rl_' . md5( $ip );
			$n   = (int) get_transient( $key );
			if ( $n >= 20 ) {
				wp_die( esc_html__( 'Too many requests. Try again later.', 'linkguard' ), '', array( 'response' => 429 ) );
			}
			set_transient( $key, $n + 1, HOUR_IN_SECONDS );
		}

		$link = self::link_for_url( $url );
		if ( ! $link ) {
			wp_die( esc_html__( 'Could not create the link.', 'linkguard' ), '', array( 'response' => 500 ) );
		}

		$target = self::short_url( $link->slug );
		if ( '' !== $code ) {
			$target = add_query_arg( 'lg', self::make_token( $link->slug, 1, false, array(), 0, $code ), $target );
		}
		wp_safe_redirect( $target, 302 );
		exit;
	}

	/* ---------- Signed step tokens (stateless) ---------- */

	private static function secret() {
		return wp_salt( 'auth' ) . '|linkguard';
	}

	/**
	 * Token payload: slug|step|issued|verified|used-post-ids|phase|shortener-code
	 * phase 0 = single-phase page, 1/2 = the two phases of a blog page.
	 */
	public static function make_token( $slug, $step, $verified, $used = array(), $phase = 0, $code = '' ) {
		$used    = implode( ',', array_map( 'intval', (array) $used ) );
		$payload = $slug . '|' . (int) $step . '|' . time() . '|' . ( $verified ? 1 : 0 ) . '|' . $used . '|' . (int) $phase . '|' . $code;
		$b64     = rtrim( strtr( base64_encode( $payload ), '+/', '-_' ), '=' );
		return $b64 . '.' . hash_hmac( 'sha256', $b64, self::secret() );
	}

	public static function read_token( $token ) {
		$parts = explode( '.', (string) $token );
		if ( 2 !== count( $parts ) ) {
			return false;
		}
		if ( ! hash_equals( hash_hmac( 'sha256', $parts[0], self::secret() ), $parts[1] ) ) {
			return false;
		}
		$payload = base64_decode( strtr( $parts[0], '-_', '+/' ) );
		$f       = explode( '|', (string) $payload );
		if ( 7 !== count( $f ) ) {
			return false;
		}
		return array(
			'slug'  => $f[0],
			'step'  => (int) $f[1],
			'ts'    => (int) $f[2],
			'v'     => (bool) (int) $f[3],
			'used'  => array_values( array_filter( array_map( 'intval', explode( ',', $f[4] ) ) ) ),
			'phase' => (int) $f[5],
			'code'  => preg_replace( '/[^A-Za-z0-9_-]/', '', $f[6] ),
		);
	}

	/** Pick a random published post, avoiding ones already shown. */
	public static function pick_post( array $used, $s ) {
		$args = array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => 1,
			'orderby'                => 'rand',
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);
		$cats = array_filter( array_map( 'intval', preg_split( '/[\s,]+/', (string) $s['blog_cats'] ) ) );
		if ( $cats ) {
			$args['category__in'] = $cats;
		}
		if ( $used ) {
			$args['post__not_in'] = $used;
		}
		$q = new WP_Query( $args );
		if ( ! $q->have_posts() && $used ) {
			unset( $args['post__not_in'] ); // every post used already: allow repeats.
			$q = new WP_Query( $args );
		}
		return $q->have_posts() ? $q->posts[0] : null;
	}

	/* ---------- Routing ---------- */

	/** Seconds of unskippable banner ad before the timer on this step (0 = no gate). */
	public static function gate_secs( $s, $step ) {
		if ( '' === trim( (string) $s['ad_gate_html'] ) ) {
			return 0;
		}
		$list = array_filter( array_map( 'intval', preg_split( '/[\s,]+/', (string) $s['ad_gate_steps'] ) ) );
		return in_array( (int) $step, $list, true ) ? max( 3, min( 30, (int) $s['ad_gate_seconds'] ) ) : 0;
	}

	/** Choose one ad link from the configured list (one per line). */
	public static function pick_ad_link( $s, $step ) {
		$lines = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) $s['ad_link'] ) ) ) );
		if ( ! $lines ) {
			return '';
		}
		if ( 'random' === $s['ad_rotate'] ) {
			return $lines[ array_rand( $lines ) ];
		}
		return 'step' === $s['ad_rotate'] ? $lines[ ( max( 1, (int) $step ) - 1 ) % count( $lines ) ] : $lines[0];
	}

	public static function body_class( $classes ) {
		if ( self::$active ) {
			$s = LinkGuard_DB::settings();
			if ( ! empty( $s['show_stepbar'] ) ) {
				$classes[] = 'lgp-active';
			}
		}
		return $classes;
	}

	public static function route() {
		$slug = get_query_var( 'linkguard' );
		if ( $slug ) {
			self::go( $slug );
			return;
		}
		if ( isset( $_GET['lg'] ) && is_singular( 'post' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			self::start_session();
		}
	}

	/** /go/slug/ : pick a random real post and send the visitor to its normal URL. */
	private static function go( $slug ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );

		$link = LinkGuard_DB::get_by_slug( $slug );
		if ( ! $link ) {
			wp_die( esc_html__( 'This link does not exist or has been removed.', 'linkguard' ), esc_html__( 'Link not found', 'linkguard' ), array( 'response' => 404 ) );
		}

		$s     = LinkGuard_DB::settings();
		$slug  = $link->slug;
		$steps = max( 1, min( 5, (int) $s['steps'] ) );

		$step     = 1;
		$verified = false;
		$used     = array();
		$code     = '';
		if ( isset( $_GET['lg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$t = self::read_token( sanitize_text_field( wp_unslash( $_GET['lg'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( $t && $t['slug'] === $slug && ( time() - $t['ts'] ) <= self::NEXT_TTL ) {
				$step     = max( 1, min( $steps, $t['step'] ) );
				$verified = $t['v'];
				$used     = $t['used'];
				$code     = $t['code'];
			}
		}

		$post_obj = ! empty( $s['blog_mode'] ) ? self::pick_post( $used, $s ) : null;
		if ( $post_obj ) {
			$token = self::make_token( $slug, $step, $verified, array_merge( $used, array( $post_obj->ID ) ), 1, $code );
			wp_safe_redirect( add_query_arg( 'lg', $token, get_permalink( $post_obj ) ), 302 );
			exit;
		}

		// Fallback: plain timer page on /go/ (blog mode off, or no posts available).
		$timer   = max( 3, min( 120, (int) $s['timer'] ) );
		$token   = self::make_token( $slug, $step, $verified, $used, 0, $code );
		$use_ts  = ( '' !== $s['turnstile_site'] && '' !== $s['turnstile_secret'] );
		$show_ts = $use_ts && ( ! empty( $s['turnstile_every'] ) || ! $verified );
		include LINKGUARD_DIR . 'templates/page.php';
		exit;
	}

	/** A real post was opened with ?lg=TOKEN: validate and switch the timer UI on. */
	private static function start_session() {
		$raw = sanitize_text_field( wp_unslash( $_GET['lg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$t   = self::read_token( $raw );
		if ( ! $t || 1 !== $t['phase'] || ( time() - $t['ts'] ) > self::TOKEN_TTL || empty( $t['used'] ) ) {
			return;
		}
		$last = end( $t['used'] );
		if ( (int) $last !== (int) get_queried_object_id() || ! LinkGuard_DB::get_by_slug( $t['slug'] ) ) {
			return;
		}
		self::$active  = true;
		self::$session = array( 't' => $t, 'token' => $raw );
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
	}

	private static function ctx() {
		static $c = null;
		if ( null !== $c ) {
			return $c;
		}
		$s      = LinkGuard_DB::settings();
		$t      = self::$session['t'];
		$steps  = max( 1, min( 5, (int) $s['steps'] ) );
		$step   = max( 1, min( $steps, $t['step'] ) );
		$use_ts = ( '' !== $s['turnstile_site'] && '' !== $s['turnstile_secret'] );
		$ad_link = self::pick_ad_link( $s, $step );
		$applies = 'all' === $s['ad_mode'] || ( 'not_last' === $s['ad_mode'] && $step < $steps ) || ( 'last' === $s['ad_mode'] && $step >= $steps );
		$c      = array(
			'ad_link' => $ad_link,
			'action'  => '' !== $ad_link && $applies,
			's'       => $s,
			'step'    => $step,
			'steps'   => $steps,
			'timer'   => max( 3, min( 120, (int) $s['timer'] ) ),
			'timer2'  => max( 3, min( 60, (int) $s['timer2'] ) ),
			'gate'    => self::gate_secs( $s, $step ),
			'show_ts' => $use_ts && ( ! empty( $s['turnstile_every'] ) || ! $t['v'] ),
		);
		return $c;
	}

	public static function enqueue() {
		if ( ! self::$active ) {
			return;
		}
		$c = self::ctx();
		$s = $c['s'];
		wp_enqueue_style( 'linkguard-panels', LINKGUARD_URL . 'assets/linkguard-panels.css', array(), LINKGUARD_VERSION );
		wp_enqueue_script( 'linkguard-blog', LINKGUARD_URL . 'assets/linkguard-blog.js', array(), LINKGUARD_VERSION, true );
		$cfg = array(
			'slug'        => self::$session['t']['slug'],
			'token'       => self::$session['token'],
			'step'        => $c['step'],
			'steps'       => $c['steps'],
			'timer'       => $c['timer'],
			'timer2'      => $c['timer2'],
			'gate'        => $c['gate'],
			'turnstile'   => $c['show_ts'] ? $s['turnstile_site'] : '',
			'pauseHidden' => ! empty( $s['pause_hidden'] ),
			'action'      => $c['action'],
			'adLink'      => $c['action'] ? $c['ad_link'] : '',
			'requireView' => ! empty( $s['require_view'] ),
			'ajax'        => admin_url( 'admin-ajax.php' ),
			'i'           => LinkGuard_UI::labels( $s, $c['step'], $c['steps'] ),
		);
		wp_add_inline_script( 'linkguard-blog', 'window.LGCFG=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/** Put the top panel before and the bottom panel after the real post content. */
	public static function inject_panels( $content ) {
		if ( ! self::$active || self::$injected || ! in_the_loop() || ! is_main_query() || ! is_singular( 'post' )
			|| doing_filter( 'get_the_excerpt' ) || (int) get_the_ID() !== (int) get_queried_object_id() ) {
			return $content;
		}
		self::$injected = true;
		$c = self::ctx();
		return LinkGuard_UI::top( $c ) . $content . LinkGuard_UI::bottom( $c );
	}

	/** Notice bar, plus a fallback for themes that don't print the post through the_content. */
	public static function footer_output() {
		if ( ! self::$active ) {
			return;
		}
		$c = self::ctx();
		if ( ! self::$injected ) {
			self::$injected = true;
			echo '<div class="lgp-fallback">' . LinkGuard_UI::top( $c ) . LinkGuard_UI::bottom( $c ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo LinkGuard_UI::overlays( $c ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo LinkGuard_UI::stepbar( $c ); // phpcs:ignore WordPress.Security.EscapeOutput
		echo LinkGuard_UI::notice(); // phpcs:ignore WordPress.Security.EscapeOutput
		if ( '' !== trim( (string) $c['s']['ad_script'] ) ) {
			echo $c['s']['ad_script']; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided ad code.
		}
	}

	public static function robots( $robots ) {
		if ( self::$active ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		}
		return $robots;
	}

	/* ---------- AJAX: step validation ---------- */

	private static function fail( $msg, $code = 400 ) {
		wp_send_json_error( array( 'message' => $msg ), $code );
	}

	/** Run the Turnstile check when required; returns the new "verified" state. */
	private static function human_check( $s, $verified ) {
		$use_ts = ( '' !== $s['turnstile_site'] && '' !== $s['turnstile_secret'] );
		if ( ! $use_ts || ( $verified && empty( $s['turnstile_every'] ) ) ) {
			return $verified;
		}
		$resp = isset( $_POST['cf-turnstile-response'] ) ? sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! self::verify_turnstile( $resp, $s['turnstile_secret'] ) ) {
			self::fail( __( 'Human verification failed. Please try again.', 'linkguard' ) );
		}
		return true;
	}

	public static function ajax_step() {
		$slug  = isset( $_POST['slug'] ) ? sanitize_text_field( wp_unslash( $_POST['slug'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$t     = self::read_token( $token );

		if ( ! $t || $t['slug'] !== $slug ) {
			self::fail( __( 'Session invalid. Please reload the page.', 'linkguard' ) );
		}

		$s   = LinkGuard_DB::settings();
		$age = time() - $t['ts'];
		if ( $age > self::TOKEN_TTL ) {
			self::fail( __( 'Session expired. Please reload the page.', 'linkguard' ) );
		}

		// Phases: 0 = plain page | 1 = top timer (after optional ad gate) | 2 = bottom "start" | 3 = bottom timer.
		$timer = max( 3, min( 120, (int) $s['timer'] ) );
		switch ( $t['phase'] ) {
			case 1:
				$need = $timer + self::gate_secs( $s, $t['step'] );
				break;
			case 2:
				$need = 0;
				break;
			case 3:
				$need = max( 3, min( 60, (int) $s['timer2'] ) );
				break;
			default:
				$need = $timer;
		}
		if ( $age < $need - 1 ) {
			self::fail( __( 'Please wait for the timer to finish.', 'linkguard' ) );
		}

		$link = LinkGuard_DB::get_by_slug( $slug );
		if ( ! $link ) {
			self::fail( __( 'This link no longer exists.', 'linkguard' ), 404 );
		}

		$verified = in_array( $t['phase'], array( 0, 1 ), true ) ? self::human_check( $s, $t['v'] ) : $t['v'];
		$use_ts   = ( '' !== $s['turnstile_site'] && '' !== $s['turnstile_secret'] );

		if ( 1 === $t['phase'] ) { // "Click to continue" at the top.
			wp_send_json_success( array(
				'phase' => 2,
				'token' => self::make_token( $slug, $t['step'], $verified, $t['used'], 2, $t['code'] ),
			) );
		}
		if ( 2 === $t['phase'] ) { // "Start timer" at the bottom.
			wp_send_json_success( array(
				'phase' => 3,
				'token' => self::make_token( $slug, $t['step'], $verified, $t['used'], 3, $t['code'] ),
			) );
		}

		// Phase 0 or 3: the step is complete.
		$steps = max( 1, min( 5, (int) $s['steps'] ) );
		if ( $t['step'] < $steps ) {
			$nt   = self::make_token( $slug, $t['step'] + 1, $verified, $t['used'], 0, $t['code'] );
			$data = array(
				'done'  => false,
				'step'  => $t['step'] + 1,
				'token' => $nt,
			);
			if ( $t['phase'] >= 1 || 'pages' === $s['mode'] ) {
				$data['next'] = add_query_arg( 'lg', $nt, self::short_url( $slug ) );
			}
			wp_send_json_success( $data );
		}

		if ( $use_ts && ! $verified ) {
			self::fail( __( 'Human verification required.', 'linkguard' ) );
		}

		// A finished session can only be redeemed once.
		$key = 'lg_done_' . md5( $token );
		if ( get_transient( $key ) ) {
			self::fail( __( 'This session was already completed. Please start again.', 'linkguard' ), 409 );
		}
		set_transient( $key, 1, self::TOKEN_TTL + 60 );

		LinkGuard_DB::increment_clicks( $link->id );

		if ( '' !== $t['code'] ) {
			$ret = self::return_url( $s, $t['code'], $steps );
			if ( '' === $ret ) {
				self::fail( __( 'Return URL is not configured.', 'linkguard' ), 500 );
			}
			wp_send_json_success( array( 'done' => true, 'url' => $ret ) );
		}

		wp_send_json_success( array( 'done' => true, 'url' => $link->url ) );
	}

	private static function verify_turnstile( $response, $secret ) {
		if ( '' === $response ) {
			return false;
		}
		$res = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
			'timeout' => 10,
			'body'    => array(
				'secret'   => $secret,
				'response' => $response,
				'remoteip' => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			),
		) );
		if ( is_wp_error( $res ) ) {
			return false;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		return ! empty( $body['success'] );
	}

	/* ---------- Shortcode & auto-convert ---------- */

	public static function link_for_url( $url ) {
		$url = esc_url_raw( trim( $url ), array( 'http', 'https' ) );
		if ( ! $url ) {
			return null;
		}
		$link = LinkGuard_DB::get_by_url( $url );
		if ( $link ) {
			return $link;
		}
		$link = LinkGuard_DB::create( $url );
		return is_wp_error( $link ) ? null : $link;
	}

	public static function shortcode( $atts, $content = null ) {
		$a = shortcode_atts( array(
			'url'   => '',
			'id'    => '',
			'text'  => '',
			'class' => 'linkguard-btn',
		), $atts, 'linkguard' );

		$link = null;
		if ( '' !== $a['id'] ) {
			$link = LinkGuard_DB::get_by_slug( sanitize_text_field( $a['id'] ) );
		} elseif ( '' !== $a['url'] ) {
			$link = self::link_for_url( $a['url'] );
		}
		if ( ! $link ) {
			return '';
		}

		$s    = LinkGuard_DB::settings();
		$text = '' !== $a['text'] ? $a['text'] : ( $content ? $content : __( 'Download', 'linkguard' ) );
		$out  = '<a class="' . esc_attr( $a['class'] ) . '" href="' . esc_url( self::short_url( $link->slug ) ) . '" rel="nofollow noopener"';
		if ( ! empty( $s['new_tab'] ) ) {
			$out .= ' target="_blank"';
		}
		return $out . '>' . esc_html( $text ) . '</a>';
	}

	private static function host_matches( $host, array $list ) {
		$host = preg_replace( '/^www\./', '', strtolower( $host ) );
		foreach ( $list as $d ) {
			$d = preg_replace( '/^www\./', '', $d );
			if ( $host === $d || substr( $host, -strlen( $d ) - 1 ) === '.' . $d ) {
				return true;
			}
		}
		return false;
	}

	public static function convert_content( $content ) {
		if ( is_admin() || is_feed() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		$s = LinkGuard_DB::settings();
		if ( empty( $s['auto_convert'] ) ) {
			return $content;
		}

		$home    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$excl    = array_filter( preg_split( '/[\s,]+/', strtolower( (string) $s['exclude_domains'] ) ) );
		$excl[]  = $home;
		$new_tab = ! empty( $s['new_tab'] );

		return preg_replace_callback(
			'/<a\s([^>]*?)href=(["\'])(https?:\/\/[^"\']+)\2([^>]*)>/i',
			function ( $m ) use ( $excl, $new_tab ) {
				$url  = html_entity_decode( $m[3] );
				$host = (string) wp_parse_url( $url, PHP_URL_HOST );
				if ( '' === $host || self::host_matches( $host, $excl ) ) {
					return $m[0];
				}
				$link = self::link_for_url( $url );
				if ( ! $link ) {
					return $m[0];
				}
				$attrs = trim( $m[1] . ' ' . $m[4] );
				$attrs = preg_replace( '/\s(rel|target)=(["\']).*?\2/i', '', ' ' . $attrs );
				$out   = '<a' . $attrs . ' href="' . esc_url( self::short_url( $link->slug ) ) . '" rel="nofollow noopener"';
				if ( $new_tab ) {
					$out .= ' target="_blank"';
				}
				return $out . '>';
			},
			$content
		);
	}
}
