<?php

/**
 * The "Smart Conditional Logic" metabox area (Vue JS).
 *
 * @since   3.0.0
 * @package Custom_Codes
 */
defined( 'ABSPATH' ) || die( 'No script kiddies please!' );
/**
 * Register the "Smart Conditional Logic" metabox.
 */
function codes_create_conditions_box() {
    $pro_badge = ( !codes_can_use_pro() ? ' <span class="codes-metabox-pro-tag">PRO</span>' : '' );
    add_meta_box(
        'codes_conditions_box',
        __( 'Smart Conditional Logic', 'custom-codes' ) . $pro_badge,
        'codes_conditions_box_html',
        'custom-code',
        'normal',
        'default'
    );
}

add_action( 'add_meta_boxes', 'codes_create_conditions_box' );
/**
 * Render Smart Conditional Logic metabox content.
 */
function codes_conditions_box_html() {
    ?>
		<div class="codes-locked-metabox">
			<div class="codes-locked-metabox-body">
				<strong><?php 
    esc_html_e( 'Target exact visitors, URLs, roles, devices, dates & WooCommerce states', 'custom-codes' );
    ?></strong>
				<p><?php 
    esc_html_e( 'Build visual AND/OR rules cleanly on top of any Location or Shortcode without writing boilerplate conditionals.', 'custom-codes' );
    ?></p>
				<div class="codes-locked-pills">
					<span><?php 
    esc_html_e( 'URL / Regex Match', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'Logged-In State', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'User Role', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'Mobile / Desktop', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'Date Schedule', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'WooCommerce Pages & Cart', 'custom-codes' );
    ?></span>
				</div>
			</div>
			<div class="codes-locked-metabox-actions">
				<a href="<?php 
    echo esc_url( codes_get_pro_cta_url() );
    ?>" target="_blank" class="button button-primary"><?php 
    echo esc_html( codes_get_pro_cta_label() );
    ?></a>
				<?php 
    if ( codes_is_expired_pro() ) {
        ?>
					<a href="<?php 
        echo esc_url( codes_fs()->get_account_url() );
        ?>" class="button"><?php 
        esc_html_e( 'Account / Activate', 'custom-codes' );
        ?></a>
				<?php 
    } else {
        ?>
					<a href="<?php 
        echo esc_url( codes_fs()->get_upgrade_url() );
        ?>" target="_blank" class="button"><?php 
        esc_html_e( 'See Lifetime Plans', 'custom-codes' );
        ?></a>
				<?php 
    }
    ?>
			</div>
		</div>
		<?php 
}
