<?php

/**
 * The "Includes" metabox area. (Vue JS)
 *
 * @since   2.0.0
 * @package Custom_Codes
 */
defined( 'ABSPATH' ) || die( 'No script kiddies please!' );
/**
 * Register the "Includes" metabox.
 */
function codes_create_includes_box() {
    global $post;
    // Registered Language.
    $current_language = get_post_meta( $post->ID, '_codes_language', true );
    if ( empty( $current_language ) ) {
        return;
    }
    $pro_badge = ( !codes_can_use_pro() ? ' <span class="codes-metabox-pro-tag">PRO</span>' : '' );
    add_meta_box(
        'codes_includes_box',
        // Unique ID.
        __( 'Includes', 'custom-codes' ) . $pro_badge,
        // Box title.
        'codes_includes_box_html',
        // Content callback, must be of type callable.
        'custom-code'
    );
}

add_action( 'add_meta_boxes', 'codes_create_includes_box', 100 );
/**
 * Includes metabox content.
 *
 * @param object $post Returns the global post object.
 */
function codes_includes_box_html(  $post  ) {
    global $codes_posts, $codes_langs;
    // Registered Language.
    $current_language = get_post_meta( $post->ID, '_codes_language', true );
    ?>
		<div class="codes-locked-metabox">
			<div class="codes-locked-metabox-body">
				<strong><?php 
    esc_html_e( 'Bundle shared helper snippets & CDN libraries cleanly', 'custom-codes' );
    ?></strong>
				<p><?php 
    esc_html_e( 'Prepend or append reusable CSS, SCSS, JS, HTML, or PHP snippets and external CDN URLs automatically.', 'custom-codes' );
    ?></p>
				<div class="codes-locked-pills">
					<span><?php 
    esc_html_e( 'Snippet Dependencies', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'CDN / External URLs', 'custom-codes' );
    ?></span>
					<span><?php 
    esc_html_e( 'Top or Bottom Placement', 'custom-codes' );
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
