<?php
/**
 * Timer page. Variables: $s, $slug, $step, $steps, $timer, $token, $show_ts.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
$accent = sanitize_hex_color( $s['accent'] ) ? $s['accent'] : '#4f46e5';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $s['title'] . ' - ' . get_bloginfo( 'name' ) ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( LINKGUARD_URL . 'assets/linkguard.css?ver=' . LINKGUARD_VERSION ); ?>">
	<style>:root{--lg-accent:<?php echo esc_html( $accent ); ?>}</style>
</head>
<body>
<main class="lg-card" id="lg"
	data-slug="<?php echo esc_attr( $slug ); ?>"
	data-token="<?php echo esc_attr( $token ); ?>"
	data-timer="<?php echo (int) $timer; ?>"
	data-steps="<?php echo (int) $steps; ?>"
	data-turnstile="<?php echo $show_ts ? '1' : ''; ?>"
	data-ts-every="<?php echo ! empty( $s['turnstile_every'] ) ? '1' : ''; ?>"
	data-step="<?php echo (int) $step; ?>"
	data-ad-link="<?php echo esc_url( LinkGuard_Front::pick_ad_link( $s, $step ) ); ?>"
	data-ad-mode="<?php echo esc_attr( $s['ad_mode'] ); ?>"
	data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>"
	data-label-step="<?php echo esc_attr__( 'Step %1$d of %2$d', 'linkguard' ); ?>"
	data-label-redirect="<?php echo esc_attr__( 'Redirecting...', 'linkguard' ); ?>"
	data-label-wait="<?php echo esc_attr__( 'Please wait...', 'linkguard' ); ?>"
	data-label-next="<?php echo esc_attr__( 'Continue', 'linkguard' ); ?>"
	data-label-final="<?php echo esc_attr( $s['button_text'] ); ?>">

	<div class="lg-site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></div>
	<h1><?php echo esc_html( $s['title'] ); ?></h1>
	<p class="lg-msg"><?php echo esc_html( $s['message'] ); ?></p>

	<?php if ( '' !== trim( (string) $s['ad_top_above'] ) ) : ?>
		<div class="lg-ad"><?php echo $s['ad_top_above']; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided ad code. ?></div>
	<?php endif; ?>

	<div class="lg-ring">
		<svg viewBox="0 0 100 100" aria-hidden="true">
			<circle class="lg-ring-bg" cx="50" cy="50" r="44"></circle>
			<circle class="lg-ring-fg" id="lg-ring" cx="50" cy="50" r="44"></circle>
		</svg>
		<span id="lg-count"><?php echo (int) $timer; ?></span>
	</div>

	<?php if ( $steps > 1 ) : ?>
		<p class="lg-step" id="lg-step"></p>
	<?php endif; ?>

	<?php if ( $show_ts ) : ?>
		<div id="lg-ts" class="cf-turnstile" data-sitekey="<?php echo esc_attr( $s['turnstile_site'] ); ?>" data-callback="lgTurnstile"></div>
	<?php endif; ?>

	<button type="button" id="lg-btn" disabled></button>
	<p class="lg-error" id="lg-error" role="alert" hidden></p>
</main>

<noscript><p class="lg-noscript"><?php esc_html_e( 'JavaScript is required to continue.', 'linkguard' ); ?></p></noscript>
<script src="<?php echo esc_url( LINKGUARD_URL . 'assets/linkguard.js?ver=' . LINKGUARD_VERSION ); ?>"></script>
<?php if ( $show_ts ) : ?>
	<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php endif; ?>
<?php
if ( '' !== trim( (string) $s['ad_script'] ) ) {
	echo $s['ad_script']; // phpcs:ignore WordPress.Security.EscapeOutput -- admin-provided ad code.
}
?>
</body>
</html>
