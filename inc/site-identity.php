<?php
/**
 * Site identity defaults and fallbacks.
 *
 * @package upTown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get the default site title.
 *
 * @return string
 *
 * @since 2.0.2
 */
function uptown_get_default_site_title() {
	return __( 'upTown Real Estate', 'uptown' );
}

/**
 * Get the default site tagline.
 *
 * @return string
 *
 * @since 2.0.2
 */
function uptown_get_default_site_tagline() {
	return __( 'A WPCasa WordPress Real Estate Theme', 'uptown' );
}

/**
 * Get the default logo URL.
 *
 * @return string
 *
 * @since 2.0.2
 */
function uptown_get_default_logo_url() {
	return UPTOWN_THEME_URI . 'img/logo.png';
}

/**
 * Check if the current request runs on the official WordPress Playground host.
 *
 * This is a hostname-based heuristic for the official hosted Playground only.
 * It is not intended to detect self-hosted Playground environments.
 *
 * @return bool
 *
 * @since 2.0.2
 */
function uptown_is_official_wordpress_playground() {
	$host = '';

	if ( isset( $_SERVER['HTTP_HOST'] ) ) {
		$host = sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) );
		$host = preg_replace( '/:\d+$/', '', $host );
	}

	if ( empty( $host ) ) {
		$host = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	}

	return 'playground.wordpress.net' === strtolower( (string) $host );
}

/**
 * Check if the Playground default logo should be enabled.
 *
 * @return bool
 *
 * @since 2.0.2
 */
function uptown_is_playground_default_logo_enabled() {
	return uptown_is_official_wordpress_playground();
}

/**
 * Set default site identity values when they are empty.
 *
 * @since 2.0.2
 */
function uptown_set_default_site_identity() {
	$site_title   = trim( (string) get_option( 'blogname', '' ) );
	$site_tagline = trim( (string) get_option( 'blogdescription', '' ) );

	if ( '' === $site_title ) {
		update_option( 'blogname', sanitize_text_field( uptown_get_default_site_title() ) );
	}

	if ( '' === $site_tagline ) {
		update_option( 'blogdescription', sanitize_text_field( uptown_get_default_site_tagline() ) );
	}
}

/**
 * Initialize the default site identity values once.
 *
 * The defaults should be visible in the Customizer on first setup, but they
 * must not be enforced after a user intentionally clears them again.
 *
 * @since 2.0.2
 */
function uptown_initialize_default_site_identity_once() {
	if ( get_option( 'uptown_site_identity_initialized', false ) ) {
		return;
	}

	uptown_set_default_site_identity();
	update_option( 'uptown_site_identity_initialized', 1 );
}
add_action( 'after_switch_theme', 'uptown_initialize_default_site_identity_once' );

/**
 * Import the default logo and assign it as custom logo.
 *
 * @return bool True on success.
 *
 * @since 2.0.2
 */
function uptown_set_playground_default_logo() {
	$logo_file = UPTOWN_THEME_DIR . 'img/logo.png';

	if ( ! file_exists( $logo_file ) || ! is_readable( $logo_file ) ) {
		return false;
	}

	$logo_contents = file_get_contents( $logo_file );

	if ( false === $logo_contents ) {
		return false;
	}

	$upload = wp_upload_bits(
		'uptown-logo.png',
		null,
		$logo_contents
	);

	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) || empty( $upload['url'] ) ) {
		return false;
	}

	$wp_filetype = wp_check_filetype( $upload['file'], null );
	$attachment  = array(
		'guid'           => esc_url_raw( $upload['url'] ),
		'post_mime_type' => isset( $wp_filetype['type'] ) ? sanitize_mime_type( $wp_filetype['type'] ) : '',
		'post_title'     => sanitize_text_field( wp_basename( $upload['file'] ) ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	);
	$attach_id   = wp_insert_attachment( $attachment, $upload['file'] );

	if ( is_wp_error( $attach_id ) || empty( $attach_id ) ) {
		return false;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$metadata = wp_generate_attachment_metadata( $attach_id, $upload['file'] );

	if ( ! empty( $metadata ) ) {
		wp_update_attachment_metadata( $attach_id, $metadata );
	}

	set_theme_mod( 'custom_logo', absint( $attach_id ) );

	return true;
}

/**
 * Set the default logo once in WordPress Playground.
 *
 * @since 2.0.2
 */
function uptown_maybe_set_playground_default_logo() {
	if ( ! uptown_is_playground_default_logo_enabled() ) {
		return;
	}

	if ( get_option( 'uptown_playground_logo_initialized', false ) ) {
		return;
	}

	if ( get_theme_mod( 'custom_logo' ) ) {
		update_option( 'uptown_playground_logo_initialized', 1 );
		return;
	}

	if ( uptown_set_playground_default_logo() ) {
		update_option( 'uptown_playground_logo_initialized', 1 );
	}
}
add_action( 'admin_init', 'uptown_maybe_set_playground_default_logo' );

/**
 * Keep older installations compatible with the default site identity values.
 *
 * @since 2.0.2
 */
function uptown_maybe_set_default_site_identity() {
	uptown_initialize_default_site_identity_once();
}
add_action( 'admin_init', 'uptown_maybe_set_default_site_identity' );
