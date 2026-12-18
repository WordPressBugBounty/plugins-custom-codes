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
 * Filter out Freemius SDK promotional admin notices so CodeKit keeps
 * promotional notices strictly scoped to its own screens without duplicates.
 *
 * @param bool  $show Whether to display the Freemius notice.
 * @param array $msg  Freemius notice payload.
 * @return bool
 */
function codes_filter_freemius_admin_notices( $show, $msg ) {

	$suppressed_ids = array( 'trial_promotion', 'affiliate_program' );

	if ( is_array( $msg ) && isset( $msg['id'] ) && in_array( $msg['id'], $suppressed_ids, true ) ) {
		return false;
	}

	return $show;
}


/**
 * Register Freemius SDK filters to disable built-in global promo notices.
 */
function codes_register_freemius_notice_filters() {

	if ( ! function_exists( 'codes_fs' ) ) {
		return;
	}

	$fs = codes_fs();
	$fs->add_filter( 'show_trial', '__return_false' );
	$fs->add_filter( 'show_affiliate_program_notice', '__return_false' );
	$fs->add_filter( 'show_admin_notice', 'codes_filter_freemius_admin_notices', 10, 2 );
}
if ( function_exists( 'codes_fs' ) ) {
	codes_register_freemius_notice_filters();
} else {
	add_action( 'codes_fs_loaded', 'codes_register_freemius_notice_filters' );
}


/**
 * Clear already-stored Freemius promotional sticky notices (e.g. after updating
 * from earlier releases) so the duplicate banner and "(1)" menu badge disappear.
 */
function codes_clear_freemius_promo_sticky_notices() {

	if ( ! function_exists( 'codes_fs' ) || ! class_exists( 'FS_Admin_Notices' ) ) {
		return;
	}

	$slug = codes_fs()->get_slug();
	if ( empty( $slug ) ) {
		return;
	}

	$fs_notices = FS_Admin_Notices::instance( $slug );
	$promo_ids  = array( 'trial_promotion', 'affiliate_program' );

	foreach ( $promo_ids as $promo_id ) {
		if ( $fs_notices->has_sticky( $promo_id ) ) {
			$fs_notices->remove_sticky( $promo_id );
		}
	}
}
add_action( 'admin_menu', 'codes_clear_freemius_promo_sticky_notices', 1 );
add_action( 'admin_init', 'codes_clear_freemius_promo_sticky_notices', 1 );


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

	if ( isset( $_GET['codes_dismiss_loyalty_offer'] ) ) {
		check_admin_referer( 'codes_notice_action' );
		update_option( '_codes_loyalty_offer_dismissed', 1 );
		wp_safe_redirect( remove_query_arg( array( 'codes_dismiss_loyalty_offer', '_wpnonce' ) ) );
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
 * Determine whether the current site is a long-term loyal Free user eligible
 * for the permanent LOYAL25 loyalty thank-you offer.
 *
 * Requires both >= 180 days of retroactive tenure (earliest of install option
 * or oldest custom-code post date) and heavy active usage (>= 5 published
 * snippets or >= 40 cumulative saves).
 *
 * @return bool
 */
function codes_is_loyal_free_user() {

	if ( codes_can_use_pro() || codes_is_expired_pro() || get_option( '_codes_loyalty_offer_dismissed' ) ) {
		return false;
	}

	$installed_at = intval( get_option( '_codes_installed_at', 0 ) );
	$earliest_ts  = $installed_at > 0 ? $installed_at : 0;

	$oldest_code = get_posts(
		array(
			'post_type'              => 'custom-code',
			'post_status'            => array( 'publish', 'draft', 'private' ),
			'posts_per_page'         => 1,
			'orderby'                => 'date',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	if ( ! empty( $oldest_code ) && ! empty( $oldest_code[0]->post_date_gmt ) ) {
		$oldest_ts = strtotime( $oldest_code[0]->post_date_gmt . ' UTC' );
		if ( false !== $oldest_ts && $oldest_ts > 0 ) {
			$earliest_ts = $earliest_ts > 0 ? min( $earliest_ts, $oldest_ts ) : $oldest_ts;
		}
	}

	if ( $earliest_ts <= 0 || ( time() - $earliest_ts ) < ( 180 * DAY_IN_SECONDS ) ) {
		return false;
	}

	$published_codes = get_posts(
		array(
			'post_type'              => 'custom-code',
			'post_status'            => 'publish',
			'posts_per_page'         => 100,
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);

	if ( count( $published_codes ) >= 5 ) {
		return true;
	}

	$total_saves = 0;
	foreach ( $published_codes as $code_id ) {
		$total_saves += intval( get_post_meta( $code_id, '_codes_savecount', true ) );
		if ( $total_saves >= 40 ) {
			return true;
		}
	}

	return false;
}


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

	// 0. Critical safety alert: auto-paused crashing PHP snippets (checked first, only on CodeKit screens).
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && 'custom-code' !== $screen->id ) {
		$errored_posts = get_posts(
			array(
				'post_type'      => 'custom-code',
				'post_status'    => array( 'draft', 'publish' ),
				'posts_per_page' => 5,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Scoped to small admin CPT notice check.
				'meta_query'     => array(
					array(
						'key'     => '_codes_last_error',
						'compare' => 'EXISTS',
					),
				),
				'fields'         => 'ids',
			)
		);

		$paused_items = array();
		foreach ( $errored_posts as $errored_id ) {
			$err_meta = get_post_meta( $errored_id, '_codes_last_error', true );
			if ( is_array( $err_meta ) && ! empty( $err_meta['auto_paused'] ) ) {
				$paused_items[] = $errored_id;
			}
		}

		if ( ! empty( $paused_items ) ) {
			$first_id     = $paused_items[0];
			$paused_count = count( $paused_items );
			$edit_link    = get_edit_post_link( $first_id );
			$title_label  = get_the_title( $first_id ) ? get_the_title( $first_id ) : '#' . $first_id;
			?>
			<div class="notice notice-error codes-plugin-notice" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px 16px;padding:12px 16px;">
				<div>
					<strong>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: Count of paused PHP snippets */
								_n(
									'CodeKit Crash Guard paused %1$d PHP snippet to protect your site:',
									'CodeKit Crash Guard paused %1$d PHP snippets to protect your site:',
									$paused_count,
									'custom-codes'
								),
								$paused_count
							)
						);
						?>
					</strong>
					<p style="margin:4px 0 0;">
						<?php echo esc_html( $title_label ); ?>
						<?php if ( $paused_count > 1 ) : ?>
							<span>
								<?php
								echo esc_html(
									sprintf(
										/* translators: 1: Additional paused snippet count */
										__( '(+%1$d more)', 'custom-codes' ),
										$paused_count - 1
									)
								);
								?>
							</span>
						<?php endif; ?>
					</p>
				</div>
				<?php if ( $edit_link ) : ?>
					<a href="<?php echo esc_url( $edit_link ); ?>" class="button button-primary"><?php esc_html_e( 'Inspect & Fix', 'custom-codes' ); ?></a>
				<?php endif; ?>
			</div>
			<?php
			return;
		}
	}

	// 0.5 Loyal long-term Free user thank-you offer (>= 180 days & power usage).
	if ( codes_is_loyal_free_user() ) {
		$dismiss_url = wp_nonce_url( add_query_arg( 'codes_dismiss_loyalty_offer', '1' ), 'codes_notice_action' );
		$pricing_url = codes_fs()->get_upgrade_url();
		$trial_url   = codes_get_pro_cta_url();
		?>
		<div class="notice notice-info codes-plugin-notice" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px 16px;padding:12px 16px;">
			<div>
				<strong><?php esc_html_e( 'Thank you for trusting CodeKit on this site!', 'custom-codes' ); ?></strong>
				<p style="margin:4px 0 0;">
					<?php
					printf(
						/* translators: 1: Permanent loyalty coupon code */
						esc_html__( 'As a longtime CodeKit user, take 25%% off any Annual or Lifetime PRO plan anytime with your personal thank-you code %1$s.', 'custom-codes' ),
						'<code>LOYAL25</code>'
					);
					?>
				</p>
			</div>
			<div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
				<a href="<?php echo esc_url( $pricing_url ); ?>" class="button button-primary"><?php esc_html_e( 'Claim 25% Loyal Discount', 'custom-codes' ); ?></a>
				<a href="<?php echo esc_url( $trial_url ); ?>" class="button"><?php echo esc_html( codes_get_pro_cta_label() ); ?></a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" style="margin-left:4px;text-decoration:none;color:#646970;"><?php esc_html_e( 'Dismiss', 'custom-codes' ); ?></a>
			</div>
		</div>
		<?php
		return;
	}

	// 1. Trial & Lifetime launch strip (non-Pro users only).
	if ( ! codes_can_use_pro() && ! get_option( '_codes_v26_promo_dismissed' ) ) {
		$has_launch_coupon = time() < strtotime( '2027-01-16 00:00:00 UTC' );
		$dismiss_url       = wp_nonce_url( add_query_arg( 'codes_dismiss_v26_promo', '1' ), 'codes_notice_action' );
		$trial_url         = codes_get_pro_cta_url();
		$pricing_url       = codes_fs()->get_upgrade_url();
		?>
		<div class="notice notice-info codes-plugin-notice" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px 16px;padding:12px 16px;">
			<div>
				<?php if ( $has_launch_coupon ) : ?>
					<strong><?php esc_html_e( 'CodeKit PRO v3.0: 7-Day Free Trial (No Card) + Lifetime Plans Now Available!', 'custom-codes' ); ?></strong>
					<p style="margin:4px 0 0;">
						<?php
						printf(
							/* translators: 1: Coupon code */
							esc_html__( 'Unlock AI Code Assistant, Shortcodes & WooCommerce Auto-Insert, Smart Conditional Logic, Revisions & 75+ Templates — save 25%% with code %1$s.', 'custom-codes' ),
							'<code>LAUNCH25</code>'
						);
						?>
					</p>
				<?php else : ?>
					<strong><?php esc_html_e( 'CodeKit PRO v3.0: 7-Day Free Trial (No Card) + Lifetime Plans Available', 'custom-codes' ); ?></strong>
					<p style="margin:4px 0 0;">
						<?php esc_html_e( 'Unlock AI Code Assistant, Shortcodes & WooCommerce Auto-Insert, Smart Conditional Logic, Revisions & 75+ Templates free for 7 days.', 'custom-codes' ); ?>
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
		<div class="notice notice-success codes-plugin-notice" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px 16px;padding:12px 16px;">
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
