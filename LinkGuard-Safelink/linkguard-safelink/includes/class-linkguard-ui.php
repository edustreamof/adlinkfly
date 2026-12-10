<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Markup for the overlays and panels injected into a real blog post.
 */
class LinkGuard_UI {

	/** Lighten (+) or darken (-) a hex colour by $pct percent. */
	public static function shade( $hex, $pct ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			$hex = '4f46e5';
		}
		$out = '#';
		foreach ( str_split( $hex, 2 ) as $c ) {
			$c    = hexdec( $c );
			$c    = $pct >= 0 ? $c + ( 255 - $c ) * $pct / 100 : $c * ( 1 + $pct / 100 );
			$out .= sprintf( '%02x', max( 0, min( 255, (int) round( $c ) ) ) );
		}
		return $out;
	}

	private static function style( $s ) {
		$a = sanitize_hex_color( $s['accent'] ) ? $s['accent'] : '#4f46e5';
		return '--lgp-accent:' . $a . ';--lgp-accent2:' . self::shade( $a, 28 ) . ';--lgp-accent-d:' . self::shade( $a, -22 ) . ';';
	}

	public static function labels( $s, $step, $steps ) {
		return array(
			'banner'      => $s['timer_banner'],
			'bannerDone'  => __( 'Done! Press the button below to continue.', 'linkguard' ),
			'waitMsg'     => __( 'Preparing your link. This only takes a moment...', 'linkguard' ),
			'viewMsg'     => __( 'Keep this box on screen. The timer pauses when you scroll away.', 'linkguard' ),
			'verifyMsg'   => __( 'Please confirm you are human to continue.', 'linkguard' ),
			'readyMsg'    => __( 'All set! Tap the button to move on.', 'linkguard' ),
			'btnWait'     => __( 'Please wait...', 'linkguard' ),
			'btnContinue' => __( 'Unlock link', 'linkguard' ),
			'startMsg'    => __( 'Press the button to start the final countdown.', 'linkguard' ),
			'countMsg'    => __( 'Hold on, almost there...', 'linkguard' ),
			'doneMsg'     => __( 'Done! Your next step is ready.', 'linkguard' ),
			'nextBtn'     => __( 'Next step', 'linkguard' ),
			'finalBtn'    => '' !== $s['button_text'] ? $s['button_text'] : __( 'Get Link', 'linkguard' ),
			'loading'     => __( 'Loading...', 'linkguard' ),
			'netErr'      => __( 'Network error. Please try again.', 'linkguard' ),
			'last'        => $step >= $steps,
		);
	}

	/** One ad code out of several separated by <!--lg-next-->, chosen by the rotation setting. */
	private static function variant( $html, $s, $step ) {
		$parts = array_values( array_filter( array_map( 'trim', explode( '<!--lg-next-->', (string) $html ) ), 'strlen' ) );
		if ( ! $parts ) {
			return '';
		}
		if ( 'random' === $s['ad_rotate'] ) {
			return $parts[ array_rand( $parts ) ];
		}
		return 'step' === $s['ad_rotate'] ? $parts[ ( max( 1, (int) $step ) - 1 ) % count( $parts ) ] : $parts[0];
	}

	private static function dots( $step, $steps ) {
		$o = '<div class="lgp-dots" aria-hidden="true">';
		for ( $i = 1; $i <= $steps; $i++ ) {
			$o .= '<i class="lgp-dot' . ( $i < $step ? ' is-done' : ( $i === $step ? ' is-current' : '' ) ) . '"></i>';
		}
		return $o . '</div>';
	}

	private static function badge( $step, $steps ) {
		/* translators: 1: current step, 2: total steps */
		return '<span class="lgp-badge">' . esc_html( sprintf( __( 'Step %1$d of %2$d', 'linkguard' ), $step, $steps ) ) . '</span>';
	}

	private static function ring( $id, $num ) {
		return '<div class="lgp-ring" data-lg="ring-' . (int) $id . '"><svg class="lgp-ring-svg" viewBox="0 0 100 100" aria-hidden="true"><defs><linearGradient id="lgp-g' . (int) $id . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" style="stop-color:var(--lgp-accent)"/><stop offset="100%" style="stop-color:var(--lgp-accent2)"/></linearGradient></defs><circle class="lgp-ring-bg" cx="50" cy="50" r="44"/><circle class="lgp-ring-fg" cx="50" cy="50" r="44" stroke="url(#lgp-g' . (int) $id . ')"/></svg>'
			. '<div class="lgp-ring-mid"><span class="lgp-ring-num">' . (int) $num . '</span><span class="lgp-ring-unit">' . esc_html__( 'seconds', 'linkguard' ) . '</span></div>'
			. '<svg class="lgp-check" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></div>';
	}

	/** Empty host + inert <template>; the script mounts the ad when its stage becomes visible. */
	private static function slot( $name, $c ) {
		$html = self::variant( isset( $c['s'][ 'ad_' . $name ] ) ? $c['s'][ 'ad_' . $name ] : '', $c['s'], $c['step'] );
		if ( '' === $html ) {
			return '';
		}
		return '<div class="lgp-slot" data-slot-host="' . esc_attr( $name ) . '" hidden></div><template data-slot="' . esc_attr( $name ) . '">' . $html . '</template>'; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided ad code.
	}

	private static function btn( $role, $label, $extra = '', $class = '' ) {
		return '<button type="button" class="lgp-btn' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '" data-lg="' . esc_attr( $role ) . '"' . $extra . '><span class="lgp-btn-t">' . esc_html( $label ) . '</span><svg class="lgp-btn-i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>';
	}

	/** Sticky "You are currently on step 2/3." bar. */
	public static function stepbar( $c ) {
		if ( empty( $c['s']['show_stepbar'] ) ) {
			return '';
		}
		return '<div class="lgp-stepbar" data-lg="stepbar" role="status">' . esc_html__( 'You are currently on step', 'linkguard' ) . ' <b>' . (int) $c['step'] . '/' . (int) $c['steps'] . '</b>.</div>';
	}

	/** Full-screen ad gate (visible from first paint so ads can render) and the "Action Required" box. */
	public static function overlays( $c ) {
		$s = $c['s'];
		ob_start();
		?>
<noscript><style>.lgp-ov{display:none!important}</style></noscript>
		<?php if ( $c['gate'] > 0 ) : ?>
<div class="lgp lgp-ov" data-lg="gate" role="dialog" aria-modal="true" style="<?php echo esc_attr( self::style( $s ) ); ?>">
	<div class="lgp-ov-box lgp-gatebox">
		<h2 class="lgp-gate-title"><?php echo esc_html( $s['gate_heading'] ); ?></h2>
		<p class="lgp-gate-text"><?php echo esc_html( $s['gate_text'] ); ?></p>
		<div class="lgp-gate-ad"><?php echo self::variant( $s['ad_gate_html'], $s, $c['step'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided ad code. ?></div>
		<div class="lgp-gate-foot">
			<div class="lgp-bar"><i data-lg="gate-bar"></i></div>
			<p><?php esc_html_e( 'Continue unlocks in', 'linkguard' ); ?> <b data-lg="gate-count"><?php echo (int) $c['gate']; ?></b>s</p>
		</div>
	</div>
</div>
		<?php endif; ?>
		<?php if ( ! empty( $c['action'] ) ) : ?>
<div class="lgp lgp-ov" data-lg="action" role="dialog" aria-modal="true" style="<?php echo esc_attr( self::style( $s ) ); ?>" hidden>
	<div class="lgp-ov-box lgp-actionbox">
		<h2 class="lgp-action-title"><span aria-hidden="true">&#9888;&#65039;</span> <?php echo esc_html( $s['action_title'] ); ?></h2>
		<p class="lgp-action-text"><?php echo esc_html( $s['action_text'] ); ?></p>
		<?php echo self::btn( 'action-btn', strtoupper( $s['continue_label'] ), '', 'lgp-btn-warm' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<p class="lgp-action-note"><?php echo esc_html( $s['action_note'] ); ?></p>
	</div>
</div>
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}

	public static function top( $c ) {
		$s = $c['s'];
		ob_start();
		?>
<section class="lgp lgp-top" data-lg="top" style="<?php echo esc_attr( self::style( $s ) ); ?>" hidden>
	<?php echo self::slot( 'top_above', $c ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="lgp-banner" data-lg="banner"><span data-lg="banner-t"><?php echo esc_html( str_replace( '{n}', (string) $c['timer'], $s['timer_banner'] ) ); ?></span></div>

	<div class="lgp-card" data-lg="stage">
		<?php echo self::dots( $c['step'], $c['steps'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo self::badge( $c['step'], $c['steps'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<h2 class="lgp-title"><?php echo esc_html( $s['title'] ); ?></h2>
		<p class="lgp-msg" data-lg="msg" aria-live="polite"><?php echo esc_html( '' !== $s['message'] ? $s['message'] : __( 'Preparing your link...', 'linkguard' ) ); ?></p>
		<?php echo self::ring( 1, $c['timer'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php if ( $c['show_ts'] ) : ?>
			<div class="lgp-ts" data-lg="ts"></div>
		<?php endif; ?>
		<?php echo self::btn( 'continue', __( 'Please wait...', 'linkguard' ), ' disabled' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<p class="lgp-err" data-lg="err" role="alert" hidden></p>
		<?php if ( ! empty( $s['pause_hidden'] ) ) : ?>
			<p class="lgp-hint"><?php esc_html_e( 'The timer runs only while this tab is open.', 'linkguard' ); ?></p>
		<?php endif; ?>
	</div>

	<?php echo self::slot( 'top_below', $c ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</section>
		<?php
		return ob_get_clean();
	}

	public static function bottom( $c ) {
		$s = $c['s'];
		ob_start();
		?>
<section class="lgp lgp-bottom" data-lg="bottom" style="<?php echo esc_attr( self::style( $s ) ); ?>" hidden>
	<?php echo self::slot( 'bottom_above', $c ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

	<div class="lgp-card">
		<?php echo self::dots( $c['step'], $c['steps'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo self::badge( $c['step'], $c['steps'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<h2 class="lgp-title"><?php echo esc_html( $c['step'] >= $c['steps'] ? __( 'Last part', 'linkguard' ) : __( 'Almost there', 'linkguard' ) ); ?></h2>
		<p class="lgp-msg" data-lg="bmsg" aria-live="polite"><?php esc_html_e( 'Press the button to start the final countdown.', 'linkguard' ); ?></p>
		<?php echo self::ring( 2, $c['timer2'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo self::btn( 'start', __( 'Start timer', 'linkguard' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<?php echo self::btn( 'next', $c['step'] >= $c['steps'] ? ( '' !== $s['button_text'] ? $s['button_text'] : __( 'Get Link', 'linkguard' ) ) : __( 'Next step', 'linkguard' ), ' hidden' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<p class="lgp-err" data-lg="berr" role="alert" hidden></p>
	</div>

	<?php echo self::slot( 'bottom_below', $c ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
</section>
		<?php
		return ob_get_clean();
	}

	public static function notice() {
		ob_start();
		?>
<div class="lgp-notice" data-lg="notice" role="status" hidden>
	<span class="lgp-notice-t"><?php esc_html_e( 'Scroll down to the end of the article to continue', 'linkguard' ); ?></span>
	<button type="button" class="lgp-notice-b" data-lg="notice-go"><?php esc_html_e( 'Scroll down', 'linkguard' ); ?> &#8595;</button>
</div>
		<?php
		return ob_get_clean();
	}
}
