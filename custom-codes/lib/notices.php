<?php
/**
 * Plugin admin notices (scoped strictly to CodeKit admin screens).
 *
 * @since   2.6.0
 * @package Custom_Codes
 */

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );


/**
 * Check whether the current screen belongs to CodeKit.
 *
 * @return bool
 */
function codes_is_plugin_screen() {

	if ( ! function_exists( 'get_current_screen' ) ) {
		return false;
	}

	$screen = get_current_screen();
	if ( ! $screen ) {
		return false;
	}

	$allowed_screens = array(
		'edit-custom-code',
		'custom-code',
		'custom-code_page_settings',
	);

	return in_array( $screen->id, $allowed_screens, true );
}


/**
 * Ensure install timestamp exists for usage-gated review prompts.
 */
function codes_track_install_time() {

	if ( ! get_option( '_codes_installed_at' ) ) {
		update_option( '_codes_installed_at', time() );
	}
}
add_action( 'admin_init', 'codes_track_install_time', 5 );


/**
 * Handle CodeKit notice dismissal / snooze actions.
 */
function codes_handle_notice_actions() {

	if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	if ( isset( $_GET['codes_dismiss_v26_promo'] ) ) {
		check_admin_referer( 'codes_notice_action' );
		update_option( '_codes_v26_promo_dismissed', 1 );
		wp_safe_redirect( remove_query_arg( array( 'codes_dismiss_v26_promo', '_wpnonce' ) ) );
		exit;
	}

	if ( isset( $_GET['codes_review_action'] ) ) {
		check_admin_referer( 'codes_notice_action' );
		$review_action = sanitize_key( wp_unslash( $_GET['codes_review_action'] ) );

		if ( 'dismiss' === $review_action ) {
			update_option( '_codes_review_notice_status', 'dismissed' );
		} elseif ( 'snooze' === $review_action ) {
			update_option( '_codes_review_notice_snooze_until', time() + ( 30 * DAY_IN_SECONDS ) );
		}

		wp_safe_redirect( remove_query_arg( array( 'codes_review_action', '_wpnonce' ) ) );
		exit;
	}
}
add_action( 'admin_init', 'codes_handle_notice_actions' );


/**
 * Check if user has sufficient real usage to show a review nudge.
 *
 * @return bool
 */
function codes_should_show_review_nudge() {

	if ( 'dismissed' === get_option( '_codes_review_notice_status', '' ) ) {
		return false;
	}

	$snooze_until = intval( get_option( '_codes_review_notice_snooze_until', 0 ) );
	if ( $snooze_until > time() ) {
		return false;
	}

	$installed_at = intval( get_option( '_codes_installed_at', 0 ) );
	$is_two_weeks = $installed_at > 0 && ( time() - $installed_at ) >= ( 14 * DAY_IN_SECONDS );

	if ( $is_two_weeks ) {
		return true;
	}

	$published_codes = get_posts(
		array(
			'post_type'      => 'custom-code',
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'fields'         => 'ids',
		)
	);

	if ( count( $published_codes ) < 2 ) {
		return false;
	}

	$total_saves = 0;
	foreach ( $published_codes as $code_id ) {
		$total_saves += intval( get_post_meta( $code_id, '_codes_savecount', true ) );
	}

	return $total_saves >= 5;
}


/**
 * Render at most one CodeKit-only admin notice per screen load.
 */
function codes_render_plugin_notices() {

	if ( ! current_user_can( 'manage_options' ) || ! codes_is_plugin_screen() ) {
		return;
	}

	// 1. Trial & Lifetime launch strip (non-Pro users only).
	if ( ! codes_can_use_pro() && ! get_option( '_codes_v26_promo_dismissed' ) ) {
		$has_launch_coupon = time() < strtotime( '2027-01-16 00:00:00 UTC' );
		$dismiss_url       = wp_nonce_url( add_query_arg( 'codes_dismiss_v26_promo', '1' ), 'codes_notice_action' );
		$trial_url         = codes_get_pro_cta_url();
		$pricing_url       = codes_fs()->get_upgrade_url();
		?>
		<div class="notice notice-info codes-plugin-notice" style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 16px;">
			<div>
				<?php if ( $has_launch_coupon ) : ?>
					<strong><?php esc_html_e( 'CodeKit PRO: 7-Day Free Trial (No Card) + Lifetime Plans Now Available!', 'custom-codes' ); ?></strong>
					<p style="margin:4px 0 0;">
						<?php
						printf(
							/* translators: 1: Coupon code */
							esc_html__( 'Try AI Code Assistant, Conditional Locations & Includes free for 7 days — or save 25%% on Annual or Lifetime plans with code %1$s.', 'custom-codes' ),
							'<code>LAUNCH25</code>'
						);
						?>
					</p>
				<?php else : ?>
					<strong><?php esc_html_e( 'CodeKit PRO: 7-Day Free Trial (No Card) + Lifetime Plans Available', 'custom-codes' ); ?></strong>
					<p style="margin:4px 0 0;">
						<?php esc_html_e( 'Try AI Code Assistant, Conditional Locations, Code Includes, and extra languages free for 7 days with zero commitment.', 'custom-codes' ); ?>
					</p>
				<?php endif; ?>
			</div>
			<div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
				<a href="<?php echo esc_url( $trial_url ); ?>" class="button button-primary"><?php echo esc_html( codes_get_pro_cta_label() ); ?></a>
				<a href="<?php echo esc_url( $pricing_url ); ?>" class="button"><?php esc_html_e( 'See Lifetime Plans', 'custom-codes' ); ?></a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" style="margin-left:4px;text-decoration:none;color:#646970;"><?php esc_html_e( 'Dismiss', 'custom-codes' ); ?></a>
			</div>
		</div>
		<?php
		return;
	}

	// 2. Usage-gated WP.org 5-star review nudge.
	if ( codes_should_show_review_nudge() ) {
		$snooze_url  = wp_nonce_url( add_query_arg( 'codes_review_action', 'snooze' ), 'codes_notice_action' );
		$dismiss_url = wp_nonce_url( add_query_arg( 'codes_review_action', 'dismiss' ), 'codes_notice_action' );
		?>
		<div class="notice notice-success codes-plugin-notice" style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:12px 16px;">
			<div>
				<strong><?php esc_html_e( 'Enjoying CodeKit?', 'custom-codes' ); ?></strong>
				<p style="margin:4px 0 0;">
					<?php esc_html_e( 'If CodeKit saves you time managing CSS, JS, and PHP snippets, a quick 5-star rating on WordPress.org helps other developers find it!', 'custom-codes' ); ?>
				</p>
			</div>
			<div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
				<a href="https://wordpress.org/support/plugin/custom-codes/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="button button-primary"><?php esc_html_e( 'Leave a 5-Star Review', 'custom-codes' ); ?></a>
				<a href="<?php echo esc_url( $snooze_url ); ?>" class="button"><?php esc_html_e( 'Remind Me Later', 'custom-codes' ); ?></a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" style="margin-left:4px;text-decoration:none;color:#646970;"><?php esc_html_e( 'Already Did', 'custom-codes' ); ?></a>
			</div>
		</div>
		<?php
	}
}
add_action( 'admin_notices', 'codes_render_plugin_notices' );
