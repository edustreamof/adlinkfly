<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class LinkGuard_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_linkguard_add', array( __CLASS__, 'handle_add' ) );
		add_action( 'admin_post_linkguard_delete', array( __CLASS__, 'handle_delete' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LINKGUARD_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=linkguard-settings' ) ) . '">' . esc_html__( 'Settings', 'linkguard' ) . '</a>' );
		return $links;
	}

	public static function menu() {
		add_menu_page( 'LinkGuard', 'LinkGuard', 'manage_options', 'linkguard', array( __CLASS__, 'page_links' ), 'dashicons-shield', 58 );
		add_submenu_page( 'linkguard', __( 'Links', 'linkguard' ), __( 'Links', 'linkguard' ), 'manage_options', 'linkguard', array( __CLASS__, 'page_links' ) );
		add_submenu_page( 'linkguard', __( 'Settings', 'linkguard' ), __( 'Settings', 'linkguard' ), 'manage_options', 'linkguard-settings', array( __CLASS__, 'page_settings' ) );
	}

	public static function register() {
		register_setting( 'linkguard_group', 'linkguard_settings', array(
			'type'              => 'array',
			'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			'default'           => LinkGuard_DB::defaults(),
		) );
	}

	public static function sanitize( $in ) {
		$d   = LinkGuard_DB::defaults();
		$old = LinkGuard_DB::settings();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		$out['timer']            = max( 3, min( 120, (int) ( $in['timer'] ?? $d['timer'] ) ) );
		$out['steps']            = max( 1, min( 5, (int) ( $in['steps'] ?? $d['steps'] ) ) );
		$out['blog_mode']        = empty( $in['blog_mode'] ) ? 0 : 1;
		$out['timer2']           = max( 3, min( 60, (int) ( $in['timer2'] ?? $d['timer2'] ) ) );
		$out['blog_cats']        = preg_replace( '/[^0-9,\s]/', '', (string) ( $in['blog_cats'] ?? '' ) );
		$out['mode']             = ( isset( $in['mode'] ) && 'inline' === $in['mode'] ) ? 'inline' : 'pages';
		$out['title']            = sanitize_text_field( $in['title'] ?? $d['title'] );
		$out['message']          = sanitize_text_field( $in['message'] ?? $d['message'] );
		$out['button_text']      = sanitize_text_field( $in['button_text'] ?? $d['button_text'] );
		$accent                  = sanitize_hex_color( $in['accent'] ?? '' );
		$out['accent']           = $accent ? $accent : $d['accent'];
		$out['new_tab']          = empty( $in['new_tab'] ) ? 0 : 1;
		$out['auto_convert']     = empty( $in['auto_convert'] ) ? 0 : 1;
		$out['exclude_domains']  = sanitize_textarea_field( $in['exclude_domains'] ?? '' );
		$out['turnstile_site']   = sanitize_text_field( $in['turnstile_site'] ?? '' );
		$out['turnstile_secret'] = sanitize_text_field( $in['turnstile_secret'] ?? '' );
		$out['turnstile_every']  = empty( $in['turnstile_every'] ) ? 0 : 1;

		// Ads (admin-provided code; only users with unfiltered_html may keep raw scripts).
		$links = array();
		foreach ( preg_split( '/\R/', (string) ( $in['ad_link'] ?? '' ) ) as $line ) {
			$u = esc_url_raw( trim( $line ), array( 'http', 'https' ) );
			if ( $u ) {
				$links[] = $u;
			}
		}
		$out['ad_link'] = implode( "\n", $links );
		$modes          = array( 'all', 'not_last', 'last', 'none' );
		$out['ad_mode'] = ( isset( $in['ad_mode'] ) && in_array( $in['ad_mode'], $modes, true ) ) ? $in['ad_mode'] : 'all';
		foreach ( array( 'ad_script', 'ad_top_above', 'ad_top_below', 'ad_bottom_above', 'ad_bottom_below', 'ad_gate_html' ) as $k ) {
			$v         = (string) ( $in[ $k ] ?? '' );
			$out[ $k ] = current_user_can( 'unfiltered_html' ) ? $v : wp_kses_post( $v );
		}
		$out['ad_gate_steps']   = preg_replace( '/[^0-9,\s]/', '', (string) ( $in['ad_gate_steps'] ?? '' ) );
		$out['ad_gate_seconds'] = max( 3, min( 30, (int) ( $in['ad_gate_seconds'] ?? $d['ad_gate_seconds'] ) ) );
		$out['pause_hidden']    = empty( $in['pause_hidden'] ) ? 0 : 1;
		$out['require_view']    = empty( $in['require_view'] ) ? 0 : 1;
		$out['show_stepbar']    = empty( $in['show_stepbar'] ) ? 0 : 1;
		$rot                    = $in['ad_rotate'] ?? 'random';
		$out['ad_rotate']       = in_array( $rot, array( 'random', 'step', 'first' ), true ) ? $rot : 'random';
		foreach ( array( 'gate_heading', 'gate_text', 'action_title', 'action_text', 'action_note', 'continue_label', 'timer_banner' ) as $k ) {
			$out[ $k ] = sanitize_text_field( $in[ $k ] ?? $d[ $k ] );
			if ( '' === $out[ $k ] ) {
				$out[ $k ] = $d[ $k ];
			}
		}

		// Intake (shortener -> WordPress).
		$out['intake_enabled']     = empty( $in['intake_enabled'] ) ? 0 : 1;
		$out['intake_require_sig'] = empty( $in['intake_require_sig'] ) ? 0 : 1;
		$param                     = preg_replace( '/[^A-Za-z0-9_]/', '', (string) ( $in['intake_param'] ?? '' ) );
		if ( '' === $param || in_array( $param, array( 'sig', 'lg', 'linkguard', 'p', 's', 'page_id' ), true ) ) {
			$param = $d['intake_param'];
		}
		$out['intake_param'] = $param;
		$secret              = sanitize_text_field( $in['intake_secret'] ?? '' );
		if ( strlen( $secret ) < 16 ) {
			$secret = ! empty( $old['intake_secret'] ) ? $old['intake_secret'] : wp_generate_password( 40, false, false );
		}
		$out['intake_secret'] = $secret;

		// Return URL template, e.g. https://linkly.site.je/final/{code}/ ({code} is protected from esc_url).
		$ret = str_replace( '{code}', 'LGCODEPH', trim( (string) ( $in['return_url'] ?? '' ) ) );
		$ret = esc_url_raw( $ret, array( 'http', 'https' ) );
		$out['return_url'] = str_replace( 'LGCODEPH', '{code}', $ret );
		return $out;
	}

	/* ---------- Actions ---------- */

	private static function back( $args ) {
		wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php?page=linkguard' ) ) );
		exit;
	}

	public static function handle_add() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'linkguard' ), 403 );
		}
		check_admin_referer( 'linkguard_add' );

		$url  = isset( $_POST['lg_url'] ) ? wp_unslash( $_POST['lg_url'] ) : '';
		$slug = isset( $_POST['lg_slug'] ) ? sanitize_text_field( wp_unslash( $_POST['lg_slug'] ) ) : '';
		$res  = LinkGuard_DB::create( $url, $slug );

		if ( is_wp_error( $res ) ) {
			self::back( array( 'lg_err' => rawurlencode( $res->get_error_message() ) ) );
		}
		self::back( array( 'lg' => 'added' ) );
	}

	public static function handle_delete() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'linkguard' ), 403 );
		}
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		check_admin_referer( 'linkguard_delete_' . $id );
		LinkGuard_DB::delete( $id );
		self::back( array( 'lg' => 'deleted' ) );
	}

	/* ---------- Pages ---------- */

	public static function page_links() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$per   = 20;
		$paged = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1;
		$rows  = LinkGuard_DB::all( $per, $paged );
		$total = LinkGuard_DB::count();
		?>
		<div class="wrap">
			<h1>LinkGuard <span style="font-weight:400;font-size:14px;color:#646970;">
				<?php
				/* translators: 1: link count, 2: click count */
				printf( esc_html__( '%1$d links, %2$d total clicks', 'linkguard' ), $total, LinkGuard_DB::total_clicks() );
				?>
			</span></h1>

			<?php if ( isset( $_GET['lg'] ) && 'added' === $_GET['lg'] ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Link created.', 'linkguard' ); ?></p></div>
			<?php elseif ( isset( $_GET['lg'] ) && 'deleted' === $_GET['lg'] ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Link deleted.', 'linkguard' ); ?></p></div>
			<?php elseif ( isset( $_GET['lg_err'] ) ) : ?>
				<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['lg_err'] ) ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:16px 0;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
				<input type="hidden" name="action" value="linkguard_add">
				<?php wp_nonce_field( 'linkguard_add' ); ?>
				<input type="url" name="lg_url" class="regular-text" style="min-width:380px" placeholder="https://example.com/your-file" required>
				<input type="text" name="lg_slug" placeholder="<?php esc_attr_e( 'custom-slug (optional)', 'linkguard' ); ?>">
				<button class="button button-primary"><?php esc_html_e( 'Create protected link', 'linkguard' ); ?></button>
			</form>

			<table class="widefat striped">
				<thead><tr>
					<th><?php esc_html_e( 'Protected link', 'linkguard' ); ?></th>
					<th><?php esc_html_e( 'Destination', 'linkguard' ); ?></th>
					<th><?php esc_html_e( 'Clicks', 'linkguard' ); ?></th>
					<th><?php esc_html_e( 'Created (UTC)', 'linkguard' ); ?></th>
					<th></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'No links yet.', 'linkguard' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $r ) :
					$short = LinkGuard_Front::short_url( $r->slug );
					$del   = wp_nonce_url( admin_url( 'admin-post.php?action=linkguard_delete&id=' . (int) $r->id ), 'linkguard_delete_' . (int) $r->id );
					?>
					<tr>
						<td><a href="<?php echo esc_url( $short ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $short ); ?></a>
							<button type="button" class="button button-small lg-copy" data-url="<?php echo esc_attr( $short ); ?>"><?php esc_html_e( 'Copy', 'linkguard' ); ?></button></td>
						<td style="max-width:360px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo esc_attr( $r->url ); ?>"><?php echo esc_html( $r->url ); ?></td>
						<td><?php echo (int) $r->clicks; ?></td>
						<td><?php echo esc_html( $r->created ); ?></td>
						<td><a href="<?php echo esc_url( $del ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this link? It will stop working.', 'linkguard' ) ); ?>');"><?php esc_html_e( 'Delete', 'linkguard' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<?php
			$pages = (int) ceil( $total / $per );
			if ( $pages > 1 ) {
				echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array(
					'base'    => add_query_arg( 'paged', '%#%' ),
					'format'  => '',
					'current' => $paged,
					'total'   => $pages,
				) ) ) . '</div></div>';
			}
			?>

			<h2 style="margin-top:32px"><?php esc_html_e( 'Usage', 'linkguard' ); ?></h2>
			<p><code>[linkguard url="https://example.com/file.zip" text="Download"]</code> &nbsp; <?php esc_html_e( 'or', 'linkguard' ); ?> &nbsp; <code>[linkguard id="slug"]</code></p>
			<p class="description"><?php esc_html_e( 'You can also turn on automatic conversion of all external links in post content under LinkGuard > Settings.', 'linkguard' ); ?></p>
		</div>
		<script>
		document.addEventListener('click', function (e) {
			var b = e.target.closest('.lg-copy'); if (!b) return;
			navigator.clipboard.writeText(b.dataset.url).then(function () {
				var t = b.textContent; b.textContent = '<?php echo esc_js( __( 'Copied', 'linkguard' ) ); ?>';
				setTimeout(function () { b.textContent = t; }, 1200);
			});
		});
		</script>
		<?php
	}

	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s = LinkGuard_DB::settings();
		$n = 'linkguard_settings';
		$f = function ( $k ) use ( $n ) {
			return esc_attr( $n . '[' . $k . ']' );
		};
		$home = home_url( '/' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'LinkGuard Settings', 'linkguard' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'linkguard_group' ); ?>

				<h2 class="title"><?php esc_html_e( '1. Shortener intake (Linkly -> WordPress)', 'linkguard' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Enable intake', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'intake_enabled' ); ?>" value="1" <?php checked( $s['intake_enabled'], 1 ); ?>> <?php esc_html_e( 'Accept ?param=URL on any front-end page and redirect to a protected timer page', 'linkguard' ); ?></label></td></tr>
					<tr><th><label for="lg-param"><?php esc_html_e( 'URL parameter name', 'linkguard' ); ?></label></th>
						<td><input id="lg-param" type="text" name="<?php echo $f( 'intake_param' ); ?>" value="<?php echo esc_attr( $s['intake_param'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Require signature', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'intake_require_sig' ); ?>" value="1" <?php checked( $s['intake_require_sig'], 1 ); ?>> <?php esc_html_e( 'Only accept links signed with the secret below (recommended)', 'linkguard' ); ?></label>
						<p class="description"><?php esc_html_e( 'Without a signature anyone can create protected links to any URL through your domain. Unsigned mode is rate limited to 20 links per visitor per hour.', 'linkguard' ); ?></p></td></tr>
					<tr><th><label for="lg-secret"><?php esc_html_e( 'Signing secret', 'linkguard' ); ?></label></th>
						<td><input id="lg-secret" type="text" class="regular-text code" name="<?php echo $f( 'intake_secret' ); ?>" value="<?php echo esc_attr( $s['intake_secret'] ); ?>" autocomplete="off">
						<p class="description"><?php esc_html_e( 'Keep this private. Paste it into your shortener (see snippet below).', 'linkguard' ); ?></p></td></tr>
					<tr><th><label for="lg-ret"><?php esc_html_e( 'Return URL (after all steps)', 'linkguard' ); ?></label></th>
						<td><input id="lg-ret" type="url" class="large-text code" name="<?php echo $f( 'return_url' ); ?>" value="<?php echo esc_attr( $s['return_url'] ); ?>" placeholder="https://linkly.site.je/final/{code}/">
						<p class="description"><?php esc_html_e( 'Used when the shortener sends ?lg_code=abc. After the last step the visitor is sent here with ?data=... (signed proof). Use {code} where the short code goes.', 'linkguard' ); ?></p></td></tr>
				</table>

				<h2 class="title"><?php esc_html_e( '2. Timer pages', 'linkguard' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="lg-timer"><?php esc_html_e( 'Top timer per step (seconds)', 'linkguard' ); ?></label></th>
						<td><input id="lg-timer" type="number" min="3" max="120" name="<?php echo $f( 'timer' ); ?>" value="<?php echo (int) $s['timer']; ?>"></td></tr>
					<tr><th><label for="lg-steps"><?php esc_html_e( 'Number of steps', 'linkguard' ); ?></label></th>
						<td><input id="lg-steps" type="number" min="1" max="5" name="<?php echo $f( 'steps' ); ?>" value="<?php echo (int) $s['steps']; ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Random blog post per step', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'blog_mode' ); ?>" value="1" <?php checked( $s['blog_mode'], 1 ); ?>> <?php esc_html_e( 'Send visitors to a random real post (its normal URL) on every step and show the timers on that page', 'linkguard' ); ?></label>
						<p class="description"><?php esc_html_e( 'Top timer, then Continue, then the visitor scrolls down to a bottom panel and presses Start timer. Falls back to the plain /go/ timer page if you have no published posts.', 'linkguard' ); ?></p></td></tr>
					<tr><th><label for="lg-timer2"><?php esc_html_e( 'Bottom timer (seconds)', 'linkguard' ); ?></label></th>
						<td><input id="lg-timer2" type="number" min="3" max="60" name="<?php echo $f( 'timer2' ); ?>" value="<?php echo (int) $s['timer2']; ?>">
						<p class="description"><?php esc_html_e( 'Starts when the visitor presses "Start timer" in the bottom panel.', 'linkguard' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Pause when tab is hidden', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'pause_hidden' ); ?>" value="1" <?php checked( $s['pause_hidden'], 1 ); ?>> <?php esc_html_e( 'Timers only count down while the visitor is looking at the tab', 'linkguard' ); ?></label></td></tr>
					<tr><th><label for="lg-cats"><?php esc_html_e( 'Only these category IDs', 'linkguard' ); ?></label></th>
						<td><input id="lg-cats" type="text" name="<?php echo $f( 'blog_cats' ); ?>" value="<?php echo esc_attr( $s['blog_cats'] ); ?>" placeholder="3, 7">
						<p class="description"><?php esc_html_e( 'Optional. Leave empty to pick from all published posts.', 'linkguard' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Step layout', 'linkguard' ); ?></th>
						<td><label><input type="radio" name="<?php echo $f( 'mode' ); ?>" value="pages" <?php checked( $s['mode'], 'pages' ); ?>> <?php esc_html_e( 'Separate page per step (new page load each time, best for ad impressions)', 'linkguard' ); ?></label><br>
						<label><input type="radio" name="<?php echo $f( 'mode' ); ?>" value="inline" <?php checked( $s['mode'], 'inline' ); ?>> <?php esc_html_e( 'Same page, timer restarts', 'linkguard' ); ?></label></td></tr>
					<tr><th><label for="lg-title"><?php esc_html_e( 'Page title', 'linkguard' ); ?></label></th>
						<td><input id="lg-title" type="text" class="regular-text" name="<?php echo $f( 'title' ); ?>" value="<?php echo esc_attr( $s['title'] ); ?>"></td></tr>
					<tr><th><label for="lg-msg"><?php esc_html_e( 'Message', 'linkguard' ); ?></label></th>
						<td><input id="lg-msg" type="text" class="large-text" name="<?php echo $f( 'message' ); ?>" value="<?php echo esc_attr( $s['message'] ); ?>"></td></tr>
					<tr><th><label for="lg-btn"><?php esc_html_e( 'Final button text', 'linkguard' ); ?></label></th>
						<td><input id="lg-btn" type="text" name="<?php echo $f( 'button_text' ); ?>" value="<?php echo esc_attr( $s['button_text'] ); ?>"></td></tr>
					<tr><th><label for="lg-accent"><?php esc_html_e( 'Accent color', 'linkguard' ); ?></label></th>
						<td><input id="lg-accent" type="color" name="<?php echo $f( 'accent' ); ?>" value="<?php echo esc_attr( $s['accent'] ); ?>"></td></tr>
				</table>

				<h2 class="title"><?php esc_html_e( '3. Cloudflare Turnstile', 'linkguard' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="lg-tsk"><?php esc_html_e( 'Site key', 'linkguard' ); ?></label></th>
						<td><input id="lg-tsk" type="text" class="regular-text" name="<?php echo $f( 'turnstile_site' ); ?>" value="<?php echo esc_attr( $s['turnstile_site'] ); ?>"></td></tr>
					<tr><th><label for="lg-tss"><?php esc_html_e( 'Secret key', 'linkguard' ); ?></label></th>
						<td><input id="lg-tss" type="password" autocomplete="off" class="regular-text" name="<?php echo $f( 'turnstile_secret' ); ?>" value="<?php echo esc_attr( $s['turnstile_secret'] ); ?>"></td></tr>
					<tr><th><?php esc_html_e( 'Check on', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'turnstile_every' ); ?>" value="1" <?php checked( $s['turnstile_every'], 1 ); ?>> <?php esc_html_e( 'Every step (otherwise only the first page)', 'linkguard' ); ?></label>
						<p class="description"><?php esc_html_e( 'Fill both keys to enable.', 'linkguard' ); ?></p></td></tr>
				</table>

				<h2 class="title"><?php esc_html_e( '4. Ads (Monetag or any network)', 'linkguard' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="lg-adl"><?php esc_html_e( 'Ad links (opened in a new tab)', 'linkguard' ); ?></label></th>
						<td><textarea id="lg-adl" rows="3" class="large-text code" name="<?php echo $f( 'ad_link' ); ?>" placeholder="https://..."><?php echo esc_textarea( $s['ad_link'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Direct/smart links, one per line. One is opened when the visitor presses Continue in the "Action Required" box (the box says so). Add several to compare networks.', 'linkguard' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Rotation', 'linkguard' ); ?></th>
						<td><select name="<?php echo $f( 'ad_rotate' ); ?>">
							<?php
							$rots = array(
								'random' => __( 'Random each time', 'linkguard' ),
								'step'   => __( 'By step (step 1 = first, step 2 = second...)', 'linkguard' ),
								'first'  => __( 'Always the first', 'linkguard' ),
							);
							foreach ( $rots as $k => $label ) {
								echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['ad_rotate'], $k, false ) . '>' . esc_html( $label ) . '</option>';
							}
							?>
						</select>
						<p class="description"><?php esc_html_e( 'Applies to ad links and to ad code in every slot: separate several ad codes inside one slot with a line containing <!--lg-next--> to rotate them and compare which pays best.', 'linkguard' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Fire ad link on', 'linkguard' ); ?></th>
						<td><select name="<?php echo $f( 'ad_mode' ); ?>">
							<?php
							$opts = array(
								'all'      => __( 'Every step', 'linkguard' ),
								'not_last' => __( 'Every step except the last', 'linkguard' ),
								'last'     => __( 'Last step only', 'linkguard' ),
								'none'     => __( 'Never', 'linkguard' ),
							);
							foreach ( $opts as $k => $label ) {
								echo '<option value="' . esc_attr( $k ) . '"' . selected( $s['ad_mode'], $k, false ) . '>' . esc_html( $label ) . '</option>';
							}
							?>
						</select></td></tr>
					<tr><th><label for="lg-ads"><?php esc_html_e( 'Ad script (page footer)', 'linkguard' ); ?></label></th>
						<td><textarea id="lg-ads" rows="3" class="large-text code" name="<?php echo $f( 'ad_script' ); ?>"><?php echo esc_textarea( $s['ad_script'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Optional network script (push / on-click). Printed in the footer of every timer page.', 'linkguard' ); ?></p></td></tr>
					<?php
					$slots = array(
						'ad_top_above'    => __( 'Top timer: ad ABOVE the timer', 'linkguard' ),
						'ad_top_below'    => __( 'Top timer: ad BELOW the timer', 'linkguard' ),
						'ad_bottom_above' => __( 'Bottom timer: ad ABOVE the timer', 'linkguard' ),
						'ad_bottom_below' => __( 'Bottom timer: ad BELOW the timer', 'linkguard' ),
					);
					foreach ( $slots as $k => $label ) {
						echo '<tr><th><label for="lg-' . esc_attr( $k ) . '">' . esc_html( $label ) . '</label></th><td><textarea id="lg-' . esc_attr( $k ) . '" rows="3" class="large-text code" name="' . $f( $k ) . '">' . esc_textarea( $s[ $k ] ) . '</textarea></td></tr>';
					}
					?>
					<tr><th colspan="2"><h3 style="margin:10px 0 0"><?php esc_html_e( 'Unskippable banner gate (before the top timer)', 'linkguard' ); ?></h3></th></tr>
					<tr><th><label for="lg-gh"><?php esc_html_e( 'Banner ad code', 'linkguard' ); ?></label></th>
						<td><textarea id="lg-gh" rows="4" class="large-text code" name="<?php echo $f( 'ad_gate_html' ); ?>"><?php echo esc_textarea( $s['ad_gate_html'] ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Shown alone for a few seconds with no way to skip it. Then it disappears and the timer appears. Leave empty to disable the gate.', 'linkguard' ); ?></p></td></tr>
					<tr><th><label for="lg-gs"><?php esc_html_e( 'Show the gate on steps', 'linkguard' ); ?></label></th>
						<td><input id="lg-gs" type="text" name="<?php echo $f( 'ad_gate_steps' ); ?>" value="<?php echo esc_attr( $s['ad_gate_steps'] ); ?>" placeholder="1,3,5">
						<p class="description"><?php esc_html_e( 'Comma separated step numbers, e.g. 1,3,5. Choose as many pages as you like.', 'linkguard' ); ?></p></td></tr>
					<tr><th><label for="lg-gsec"><?php esc_html_e( 'Gate length (seconds)', 'linkguard' ); ?></label></th>
						<td><input id="lg-gsec" type="number" min="3" max="30" name="<?php echo $f( 'ad_gate_seconds' ); ?>" value="<?php echo (int) $s['ad_gate_seconds']; ?>"></td></tr>
				</table>

				<h2 class="title"><?php esc_html_e( '4b. Screen texts & revenue controls', 'linkguard' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="lg-gh1"><?php esc_html_e( 'Ad gate heading', 'linkguard' ); ?></label></th>
						<td><input id="lg-gh1" type="text" class="large-text" name="<?php echo $f( 'gate_heading' ); ?>" value="<?php echo esc_attr( $s['gate_heading'] ); ?>"></td></tr>
					<tr><th><label for="lg-gt"><?php esc_html_e( 'Ad gate text', 'linkguard' ); ?></label></th>
						<td><input id="lg-gt" type="text" class="large-text" name="<?php echo $f( 'gate_text' ); ?>" value="<?php echo esc_attr( $s['gate_text'] ); ?>"></td></tr>
					<tr><th><label for="lg-at"><?php esc_html_e( 'Action box title', 'linkguard' ); ?></label></th>
						<td><input id="lg-at" type="text" class="regular-text" name="<?php echo $f( 'action_title' ); ?>" value="<?php echo esc_attr( $s['action_title'] ); ?>"></td></tr>
					<tr><th><label for="lg-ax"><?php esc_html_e( 'Action box text', 'linkguard' ); ?></label></th>
						<td><input id="lg-ax" type="text" class="large-text" name="<?php echo $f( 'action_text' ); ?>" value="<?php echo esc_attr( $s['action_text'] ); ?>"></td></tr>
					<tr><th><label for="lg-an"><?php esc_html_e( 'Action box small note', 'linkguard' ); ?></label></th>
						<td><input id="lg-an" type="text" class="large-text" name="<?php echo $f( 'action_note' ); ?>" value="<?php echo esc_attr( $s['action_note'] ); ?>"></td></tr>
					<tr><th><label for="lg-cl"><?php esc_html_e( 'Continue button text', 'linkguard' ); ?></label></th>
						<td><input id="lg-cl" type="text" name="<?php echo $f( 'continue_label' ); ?>" value="<?php echo esc_attr( $s['continue_label'] ); ?>"></td></tr>
					<tr><th><label for="lg-tb"><?php esc_html_e( 'Green timer banner', 'linkguard' ); ?></label></th>
						<td><input id="lg-tb" type="text" class="large-text" name="<?php echo $f( 'timer_banner' ); ?>" value="<?php echo esc_attr( $s['timer_banner'] ); ?>">
						<p class="description"><?php esc_html_e( '{n} is replaced by the live number of seconds left.', 'linkguard' ); ?></p></td></tr>
					<tr><th><?php esc_html_e( 'Step bar', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'show_stepbar' ); ?>" value="1" <?php checked( $s['show_stepbar'], 1 ); ?>> <?php esc_html_e( 'Show "You are currently on step 2/3" at the top of the page', 'linkguard' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Viewable-time timer', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'require_view' ); ?>" value="1" <?php checked( $s['require_view'], 1 ); ?>> <?php esc_html_e( 'Top timer only counts while the timer box (and the ads around it) is at least half on screen', 'linkguard' ); ?></label>
						<p class="description"><?php esc_html_e( 'More ads are actually seen, which raises viewability and usually CPM.', 'linkguard' ); ?></p></td></tr>

				</table>

				<h2 class="title"><?php esc_html_e( '5. Links in posts', 'linkguard' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th><?php esc_html_e( 'Open in new tab', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'new_tab' ); ?>" value="1" <?php checked( $s['new_tab'], 1 ); ?>> <?php esc_html_e( 'For shortcode and auto-converted links', 'linkguard' ); ?></label></td></tr>
					<tr><th><?php esc_html_e( 'Auto-convert external links', 'linkguard' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo $f( 'auto_convert' ); ?>" value="1" <?php checked( $s['auto_convert'], 1 ); ?>> <?php esc_html_e( 'Replace external links in post content with protected links', 'linkguard' ); ?></label></td></tr>
					<tr><th><label for="lg-excl"><?php esc_html_e( 'Excluded domains', 'linkguard' ); ?></label></th>
						<td><textarea id="lg-excl" rows="3" class="large-text" name="<?php echo $f( 'exclude_domains' ); ?>" placeholder="youtube.com&#10;github.com"><?php echo esc_textarea( $s['exclude_domains'] ); ?></textarea></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<hr>
			<h2><?php esc_html_e( 'Linkly integration', 'linkguard' ); ?></h2>
			<p><?php esc_html_e( 'Linkly side: instead of redirecting /abc to the destination, redirect to WordPress with a signed code (see the Linkly files provided with this plugin):', 'linkguard' ); ?></p>
<pre style="background:#1d2327;color:#f0f0f1;padding:14px;border-radius:6px;overflow:auto;"><?php
echo esc_html(
"\$secret = '" . $s['intake_secret'] . "';
\$sig    = hash_hmac('sha256', \$code . '|', \$secret);
header('Location: " . $home . "?lg_code=' . rawurlencode(\$code) . '&sig=' . \$sig, true, 302);
exit;"
);
?></pre>
			<p class="description"><?php esc_html_e( 'The same secret goes into Linkly’s lg-config.php so it can verify the ?data= value on the final page.', 'linkguard' ); ?></p>

			<h3><?php esc_html_e( 'Signed link tester', 'linkguard' ); ?></h3>
			<p><input type="text" id="lg-test-url" class="regular-text" placeholder="abc  (Linkly code)  or  https://destination"> <button type="button" class="button" id="lg-test-btn"><?php esc_html_e( 'Generate', 'linkguard' ); ?></button></p>
			<p><input type="text" id="lg-test-out" class="large-text code" readonly></p>
			<script>
			(function () {
				var home = <?php echo wp_json_encode( $home ); ?>, param = <?php echo wp_json_encode( $s['intake_param'] ); ?>, secret = <?php echo wp_json_encode( $s['intake_secret'] ); ?>;
				document.getElementById('lg-test-btn').addEventListener('click', function () {
					var v = document.getElementById('lg-test-url').value.trim(), out = document.getElementById('lg-test-out');
					if (!v) { return; }
					if (!window.crypto || !crypto.subtle) { out.value = 'Needs HTTPS (secure context).'; return; }
					var isUrl = /^https?:\/\//i.test(v), msg = isUrl ? v : v + '|', enc = new TextEncoder();
					crypto.subtle.importKey('raw', enc.encode(secret), { name: 'HMAC', hash: 'SHA-256' }, false, ['sign'])
						.then(function (k) { return crypto.subtle.sign('HMAC', k, enc.encode(msg)); })
						.then(function (sig) {
							var hex = Array.prototype.map.call(new Uint8Array(sig), function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
							out.value = home + '?' + (isUrl ? param + '=' + encodeURIComponent(v) : 'lg_code=' + encodeURIComponent(v)) + '&sig=' + hex;
						});
				});
			})();
			</script>
		</div>
		<?php
	}
}
