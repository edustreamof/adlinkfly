<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LinkGuard_DB {

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'linkguard_links';
	}

	public static function defaults() {
		return array(
			'timer'            => 10,
			'steps'            => 1,
			'title'            => 'Your link is almost ready',
			'message'          => 'Please wait while we prepare your link.',
			'button_text'      => 'Get Link',
			'accent'           => '#4f46e5',
			'new_tab'          => 1,
			'auto_convert'     => 0,
			'exclude_domains'  => '',
			'turnstile_site'   => '',
			'turnstile_secret' => '',
			'turnstile_every'  => 0,
			'mode'             => 'pages',
			'blog_mode'        => 1,
			'timer2'           => 5,
			'blog_cats'        => '',
			'ad_link'          => '',
			'ad_mode'          => 'all',
			'ad_script'        => '',
			'ad_top_above'     => '',
			'ad_top_below'     => '',
			'ad_bottom_above'  => '',
			'ad_bottom_below'  => '',
			'ad_gate_html'     => '',
			'ad_gate_steps'    => '1,3,5',
			'ad_gate_seconds'  => 5,
			'pause_hidden'     => 1,
			'ad_rotate'        => 'random',
			'require_view'     => 0,
			'show_stepbar'     => 1,
			'gate_heading'     => 'Sponsored content',
			'gate_text'        => 'Please view the sponsored content below. Your link unlocks in a moment.',
			'action_title'     => 'Action Required',
			'action_text'      => 'Press "Continue" to open our sponsor in a new tab, then come back to this page to unlock your link.',
			'action_note'      => 'This helps us keep the content free',
			'continue_label'   => 'Continue',
			'timer_banner'     => 'Please wait {n} seconds to get your link',
			'intake_enabled'   => 1,
			'intake_param'     => 'protected_url',
			'intake_secret'    => '',
			'return_url'       => '',
			'intake_require_sig' => 1,
		);
	}

	public static function settings() {
		$opt = get_option( 'linkguard_settings', array() );
		if ( ! is_array( $opt ) ) {
			$opt = array();
		}
		// Upgrade from 1.x: the single banner became the "top, above timer" slot.
		if ( ! empty( $opt['ad_banner'] ) && empty( $opt['ad_top_above'] ) ) {
			$opt['ad_top_above'] = $opt['ad_banner'];
		}
		return wp_parse_args( $opt, self::defaults() );
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();
		$sql     = 'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			slug varchar(64) NOT NULL,
			url text NOT NULL,
			url_hash char(32) NOT NULL,
			clicks bigint(20) unsigned NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY slug (slug),
			KEY url_hash (url_hash)
		) $charset;";
		dbDelta( $sql );
		add_option( 'linkguard_settings', self::defaults() );
		self::ensure_secret();
	}

	/** Make sure an intake signing secret exists. */
	public static function ensure_secret() {
		$opt = get_option( 'linkguard_settings', array() );
		if ( ! is_array( $opt ) ) {
			$opt = array();
		}
		if ( empty( $opt['intake_secret'] ) ) {
			$opt['intake_secret'] = wp_generate_password( 40, false, false );
			update_option( 'linkguard_settings', $opt );
		}
	}

	public static function get_by_slug( $slug ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE slug = %s', $slug ) );
	}

	public static function get_by_url( $url ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE url_hash = %s ORDER BY id ASC LIMIT 1', md5( $url ) ) );
	}

	/**
	 * Create a protected link. Returns the row object or WP_Error.
	 */
	public static function create( $url, $slug = '' ) {
		global $wpdb;

		$url = esc_url_raw( trim( $url ), array( 'http', 'https' ) );
		if ( ! $url || ! wp_parse_url( $url, PHP_URL_HOST ) ) {
			return new WP_Error( 'lg_url', __( 'Please enter a valid http(s) URL.', 'linkguard' ) );
		}

		$slug = trim( $slug );
		if ( '' !== $slug ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]{3,64}$/', $slug ) ) {
				return new WP_Error( 'lg_slug', __( 'Slug must be 3-64 characters: letters, numbers, dash or underscore.', 'linkguard' ) );
			}
			if ( self::get_by_slug( $slug ) ) {
				return new WP_Error( 'lg_slug_taken', __( 'That slug is already in use.', 'linkguard' ) );
			}
		} else {
			do {
				$slug = wp_generate_password( 6, false, false );
			} while ( self::get_by_slug( $slug ) );
		}

		$ok = $wpdb->insert(
			self::table(),
			array(
				'slug'     => $slug,
				'url'      => $url,
				'url_hash' => md5( $url ),
				'clicks'   => 0,
				'created'  => current_time( 'mysql', true ),
			),
			array( '%s', '%s', '%s', '%d', '%s' )
		);
		if ( ! $ok ) {
			return new WP_Error( 'lg_db', __( 'Could not save the link.', 'linkguard' ) );
		}
		return self::get_by_slug( $slug );
	}

	public static function delete( $id ) {
		global $wpdb;
		return $wpdb->delete( self::table(), array( 'id' => (int) $id ), array( '%d' ) );
	}

	public static function increment_clicks( $id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::table() . ' SET clicks = clicks + 1 WHERE id = %d', $id ) );
	}

	public static function all( $per_page = 20, $page = 1 ) {
		global $wpdb;
		$offset = max( 0, ( $page - 1 ) * $per_page );
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' ORDER BY id DESC LIMIT %d OFFSET %d', $per_page, $offset ) );
	}

	public static function count() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() );
	}

	public static function total_clicks() {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COALESCE(SUM(clicks),0) FROM ' . self::table() );
	}
}
