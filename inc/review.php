<?php
/**
 * Admin review notice functions.
 *
 * @package upTown
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'UPTOWN_REVIEW_NOTICE_OPTION' ) ) {
	define( 'UPTOWN_REVIEW_NOTICE_OPTION', 'uptown_review_notice_timestamp' );
}

if ( ! defined( 'UPTOWN_REVIEW_NOTICE_DISMISSED_META' ) ) {
	define( 'UPTOWN_REVIEW_NOTICE_DISMISSED_META', 'uptown_review_notice_dismissed' );
}

if ( ! defined( 'UPTOWN_REVIEW_NOTICE_URL' ) ) {
	define( 'UPTOWN_REVIEW_NOTICE_URL', 'https://wordpress.org/support/theme/uptown/reviews/#new-post' );
}

/**
 * Set the initial timestamp for the admin review notice.
 *
 * @since 2.1.0
 */
function uptown_set_review_notice_timestamp() {
	update_option( UPTOWN_REVIEW_NOTICE_OPTION, current_time( 'timestamp' ) );
}
add_action( 'after_switch_theme', 'uptown_set_review_notice_timestamp' );

/**
 * Make sure the review notice timestamp exists.
 * This keeps existing installations compatible.
 *
 * @since 2.1.0
 */
function uptown_maybe_set_review_notice_timestamp() {
	if ( get_option( UPTOWN_REVIEW_NOTICE_OPTION, false ) ) {
		return;
	}

	uptown_set_review_notice_timestamp();
}
add_action( 'admin_init', 'uptown_maybe_set_review_notice_timestamp' );

/**
 * Check if the admin review notice should be displayed.
 *
 * @return bool True when the notice should be shown.
 *
 * @since 2.1.0
 */
function uptown_should_show_review_notice() : bool {
	$timestamp = absint( get_option( UPTOWN_REVIEW_NOTICE_OPTION, 0 ) );

	if ( ! current_user_can( 'manage_options' ) ) {
		return false;
	}

	if ( get_user_meta( get_current_user_id(), UPTOWN_REVIEW_NOTICE_DISMISSED_META, true ) ) {
		return false;
	}

	if ( empty( $timestamp ) ) {
		return false;
	}

	return current_time( 'timestamp' ) >= ( $timestamp + ( 7 * DAY_IN_SECONDS ) );
}

/**
 * Get the recipient name for the admin review notice.
 *
 * @return string
 *
 * @since 2.1.0
 */
function uptown_get_review_notice_recipient_name() : string {
	$current_user = wp_get_current_user();
	$first_name   = isset( $current_user->first_name ) ? trim( $current_user->first_name ) : '';
	$display_name = isset( $current_user->display_name ) ? trim( $current_user->display_name ) : '';

	if ( ! empty( $first_name ) ) {
		return $first_name;
	}

	if ( ! empty( $display_name ) ) {
		return $display_name;
	}

	return __( 'there', 'uptown' );
}

/**
 * Get the allowed HTML tags for the admin review notice.
 *
 * @return array
 *
 * @since 2.1.0
 */
function uptown_get_review_notice_allowed_html() : array {
	return array(
		'a'      => array(
			'aria-label' => array(),
			'class'      => array(),
			'href'       => array(),
			'rel'        => array(),
			'target'     => array(),
		),
		'br'     => array(),
		'strong' => array(),
	);
}

/**
 * Enqueue assets for the admin review notice.
 *
 * @since 2.1.0
 */
function uptown_enqueue_review_notice_assets() {
	$styles = '
		.uptown-review-notice__inner {
			display: flex;
			gap: 18px;
			padding: 14px 54px 14px 18px;
		}

		.uptown-review-notice__media {
			flex: 0 0 auto;
		}

		.uptown-review-notice__image {
			display: block;
			width: 90px;
			height: 62px;
			object-fit: contain;
			margin-top: 5px;
		}

		.uptown-review-notice__content {
			display: flex;
			flex: 1 1 auto;
			flex-direction: column;
		}

		.uptown-review-notice__text,
		.uptown-review-notice__actions {
			margin: 0;
		}

		.uptown-review-notice__text {
			color: #2c3338;
			font-size: 13px;
			line-height: 1.45;
			margin-top: 0 !important;
		}

		.uptown-review-notice__text-link {
			color: #2271b1;
			text-decoration: underline;
		}

		.uptown-review-notice__text-link:hover,
		.uptown-review-notice__text-link:focus {
			color: #135e96;
		}

		.uptown-review-notice__stars {
			color: #2f6da3;
			letter-spacing: 1px;
			white-space: nowrap;
		}

		.uptown-review-notice__actions {
			display: flex;
			flex-wrap: wrap;
			gap: 10px;
		}

		.uptown-review-notice__button {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			min-height: 32px;
			padding: 0 12px;
			border: 1px solid #2271b1;
			border-radius: 2px;
			background: #ffffff;
			box-shadow: none;
			color: #2271b1;
			font-weight: 500;
			line-height: 30px;
			text-decoration: none !important;
			cursor: pointer;
		}

		.uptown-review-notice__button:hover,
		.uptown-review-notice__button:focus {
			border-color: #135e96;
			background: #f0f6fc;
			box-shadow: none;
			color: #135e96;
		}

		.uptown-review-notice__button-icon {
			display: inline-block;
			font-weight: 700;
			line-height: 1;
		}

		.uptown-review-notice__button-icon-star {
			color: #f0b849;
		}

		.uptown-review-notice__button-icon-close {
			color: #d63638;
		}

		@media (max-width: 782px) {
			.uptown-review-notice__inner {
				padding-right: 44px;
			}
		}

		@media (max-width: 600px) {
			.uptown-review-notice__inner {
				gap: 12px;
				padding: 14px 40px 14px 14px;
			}

			.uptown-review-notice__image {
				width: 52px;
				height: 52px;
			}
		}
	';
	$script = "
		jQuery( function( $ ) {
			var \$notice = $( '.uptown-review-notice' );
			var dismissNotice = function() {
				$.post(
					ajaxurl,
					{
						action: 'uptown_dismiss_review_notice',
						nonce: \$notice.data( 'nonce' )
					}
				);
			};

			if ( ! \$notice.length ) {
				return;
			}

			\$notice.on( 'click', '.notice-dismiss', function() {
				dismissNotice();
			} );

			\$notice.on( 'click', '.uptown-review-notice__button-dismiss', function() {
				dismissNotice();
				\$notice.fadeOut( 180, function() {
					\$notice.remove();
				} );
			} );
		} );
	";

	if ( ! uptown_should_show_review_notice() ) {
		return;
	}

	wp_register_style( 'uptown-admin-review-notice', false, array(), UPTOWN_THEME_VERSION );
	wp_enqueue_style( 'uptown-admin-review-notice' );
	wp_add_inline_style( 'uptown-admin-review-notice', $styles );

	wp_enqueue_script( 'jquery' );
	wp_add_inline_script( 'jquery', $script );
}
add_action( 'admin_enqueue_scripts', 'uptown_enqueue_review_notice_assets' );

/**
 * Display the admin review notice.
 *
 * @since 2.1.0
 */
function uptown_notice_review() {
	if ( ! uptown_should_show_review_notice() ) {
		return;
	}

	$allowed_html = uptown_get_review_notice_allowed_html();
	$user_name    = '<strong>' . esc_html( uptown_get_review_notice_recipient_name() ) . '</strong>';
	$image_url    = UPTOWN_THEME_URI . 'img/logo.png';
	$stars_link   = sprintf(
		'<a href="%1$s" target="_blank" rel="noopener noreferrer" class="uptown-review-notice__text-link uptown-review-notice__stars" aria-label="%2$s">&#9733;&#9733;&#9733;&#9733;&#9733;</a>',
		esc_url( UPTOWN_REVIEW_NOTICE_URL ),
		esc_attr__( 'Rate upTown on WordPress.org', 'uptown' )
	);
	$wporg_link   = sprintf(
		'<a href="%1$s" target="_blank" rel="noopener noreferrer" class="uptown-review-notice__text-link">%2$s</a>',
		esc_url( UPTOWN_REVIEW_NOTICE_URL ),
		esc_html__( 'WordPress.org', 'uptown' )
	);
	$message      = sprintf(
		wp_kses(
			__(
				'Hey %1$s, you have used this free theme for some time now, and we hope it works well for you!<br>The upTown theme has taken a lot of time and effort to build, and it would help a lot if you could rate upTown %2$s on %3$s.<br>It costs you nothing, but it helps other users discover the theme. Thanks for your time.',
				'uptown'
			),
			$allowed_html
		),
		$user_name,
		$stars_link,
		$wporg_link
	);

	?>
	<div class="notice notice-info is-dismissible uptown-review-notice" data-nonce="<?php echo esc_attr( wp_create_nonce( 'uptown_dismiss_review_notice' ) ); ?>">
		<div class="uptown-review-notice__inner">
			<div class="uptown-review-notice__media">
				<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr__( 'upTown', 'uptown' ); ?>" class="uptown-review-notice__image" />
			</div>
			<div class="uptown-review-notice__content">
				<p class="uptown-review-notice__text"><?php echo wp_kses( $message, $allowed_html ); ?></p>
				<p class="uptown-review-notice__actions">
					<a href="<?php echo esc_url( UPTOWN_REVIEW_NOTICE_URL ); ?>" target="_blank" rel="noopener noreferrer" class="uptown-review-notice__button"><span class="uptown-review-notice__button-icon uptown-review-notice__button-icon-star">&#9733;</span><?php echo esc_html__( 'Review upTown', 'uptown' ); ?></a>
					<button type="button" class="uptown-review-notice__button uptown-review-notice__button-dismiss"><span class="uptown-review-notice__button-icon uptown-review-notice__button-icon-close">&#10005;</span><?php echo esc_html__( "No, I don't like it", 'uptown' ); ?></button>
				</p>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'admin_notices', 'uptown_notice_review' );

/**
 * Store the dismiss state for the current user.
 *
 * @since 2.1.0
 */
function uptown_dismiss_review_notice() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error();
	}

	check_ajax_referer( 'uptown_dismiss_review_notice', 'nonce' );

	update_user_meta( get_current_user_id(), UPTOWN_REVIEW_NOTICE_DISMISSED_META, current_time( 'timestamp' ) );

	wp_send_json_success();
}
add_action( 'wp_ajax_uptown_dismiss_review_notice', 'uptown_dismiss_review_notice' );
