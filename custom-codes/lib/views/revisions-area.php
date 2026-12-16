<?php

/**
 * The "Code Revisions" metabox area (Vue JS).
 *
 * @since   3.0.0
 * @package Custom_Codes
 */
defined( 'ABSPATH' ) || die( 'No script kiddies please!' );
/**
 * Register the "Code Revisions" metabox.
 */
function codes_create_revisions_box() {
    $pro_badge = ( !codes_can_use_pro() ? ' <span class="codes-metabox-pro-tag">PRO</span>' : '' );
    add_meta_box(
        'codes_revisions_box',
        __( 'Code Revisions', 'custom-codes' ) . $pro_badge,
        'codes_revisions_box_html',
        'custom-code',
        'normal',
        'low'
    );
}

add_action( 'add_meta_boxes', 'codes_create_revisions_box' );
/**
 * Render Code Revisions metabox content.
 */
function codes_revisions_box_html() {
    ?>
		<div class="codes-locked-metabox">
			<div class="codes-locked-metabox-body">
				<strong><?php 
    esc_html_e( 'Automatic revision history, side-by-side diff & 1-click restore', 'custom-codes' );
    ?></strong>
				<p><?php 
    esc_html_e( 'Never lose working code after an edit — inspect changes line by line and roll back in one click.', 'custom-codes' );
    ?></p>
				<div class="codes-locked-pills">
					<span><?php 
    esc_html_e( 'Up to 20 Snapshots / Code', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'Side-by-Side Diff Viewer', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( '1-Click Safe Restore', 'custom-codes' );
    ?></span>
				</div>
			</div>
			<div class="codes-locked-metabox-actions">
				<a href="<?php 
    echo esc_url( codes_get_pro_cta_url() );
    ?>" target="_blank" class="button"><?php 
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
