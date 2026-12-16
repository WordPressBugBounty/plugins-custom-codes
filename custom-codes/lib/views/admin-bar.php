<?php
/**
 * WP Top Admin Bar view.
 *
 * @since   2.0.0
 * @package Custom_Codes
 */

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );


/**
 * Add menu items.
 *
 * @param object $wp_admin_bar Returns the WordPress Admin Bar object.
 */
function codes_wp_adminbar( $wp_admin_bar ) {
	global $codes_posts;

	if ( ! current_user_can( 'manage_options' ) // Only show for admins.
		|| ! boolval( get_option( '_codes_admin_bar' ) ) // If hidden from the settings.
	) {
		return;
	}

	// Create the menu.
	if ( codes_has_wp_svg_icon() ) {
		$node_args = array(
			'id'    => 'codes',
			'icon'  => 'custom-codes/codes',
			'title' => '<span class="ab-label">' . esc_html__( 'Codes', 'custom-codes' ) . '</span>',
			'href'  => admin_url( 'edit.php?post_type=custom-code' ),
			'meta'  => array(
				'menu_title' => __( 'Codes', 'custom-codes' ),
			),
		);
	} else {
		$node_args = array(
			'id'    => 'codes',
			'title' => '
				<span class="ab-icon custom-codes" aria-hidden="true"><img src="' . esc_url( CODES_PLUGIN_URL . 'assets/image/icon-codes-light.svg' ) . '" width="20" height="20" alt=""></span><span class="ab-label">' . esc_html__( 'Codes', 'custom-codes' ) . '</span>
				<style> #wpadminbar #wp-admin-bar-codes .ab-icon.custom-codes{ opacity: 0.6; } #wpadminbar #wp-admin-bar-codes:hover .ab-icon.custom-codes{ opacity: 1; } #wpadminbar #wp-admin-bar-codes .ab-icon.custom-codes img{ display: block; width: 20px; height: 20px; max-width: none; margin: 0; padding: 0; } </style>
			',
			'href'  => admin_url( 'edit.php?post_type=custom-code' ),
		);
	}

	$wp_admin_bar->add_node( $node_args );

	foreach ( $codes_posts as $key => $code_post ) {

		if ( $key > 8 ) {
			break;
		}

		$wp_admin_bar->add_node(
			array(
				'id'     => 'codes-' . $code_post->ID,
				'title'  => empty( $code_post->post_title ) ? __( 'Untitled Code', 'custom-codes' ) : $code_post->post_title,
				'href'   => admin_url( "post.php?post=$code_post->ID&action=edit" ),
				'parent' => 'codes',
			)
		);

	}

	$wp_admin_bar->add_node(
		array(
			'id'     => 'all_codes',
			'title'  => __( 'All Codes', 'custom-codes' ),
			'href'   => admin_url( 'edit.php?post_type=custom-code' ),
			'parent' => 'codes',
		)
	);

	$wp_admin_bar->add_node(
		array(
			'id'     => 'new_code',
			'title'  => __( '+ New Code', 'custom-codes' ),
			'href'   => admin_url( 'post-new.php?post_type=custom-code' ),
			'parent' => 'codes',
		)
	);
}
add_action( 'admin_bar_menu', 'codes_wp_adminbar', 9999 );
