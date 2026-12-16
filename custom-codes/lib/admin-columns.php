<?php

/**
 * Admin posts list columns
 *
 * @since   2.0.0
 * @package Custom_Codes
 */
defined( 'ABSPATH' ) || die( 'No script kiddies please!' );
/**
 * Admin Columns.
 *
 * @param array $columns Returns current admin columns.
 */
function codes_admin_columns(  $columns  ) {
    $new_column = $columns;
    array_splice( $new_column, 2 );
    $new_column['language'] = __( 'Language / Purpose', 'custom-codes' );
    $new_column['location'] = __( 'Location', 'custom-codes' );
    $new_column['menu_order'] = __( 'Release Order', 'custom-codes' );
    $new_column['author'] = __( 'Author', 'custom-codes' );
    return array_merge( $new_column, $columns );
}

add_filter( 'manage_custom-code_posts_columns', 'codes_admin_columns' );
/**
 * Column contents.
 *
 * @param string $column  Returns the current column name.
 * @param int    $post_ID Returns the current post ID.
 */
function codes_column_content(  $column, $post_ID  ) {
    global $wp_filesystem, $codes_langs;
    if ( 'language' === $column ) {
        $language_text = __( 'Not selected', 'custom-codes' );
        $language = get_post_meta( $post_ID, '_codes_language', true );
        if ( !empty( $language ) ) {
            $language_key = array_search( $language, array_column( $codes_langs, 'id' ), true );
            $language_data = $codes_langs[$language_key];
            $language_text = ( 'Custom Functions' === $language_data->name ? 'PHP' : $language_data->name );
        }
        echo esc_html( $language_text );
        $last_error = get_post_meta( $post_ID, '_codes_last_error', true );
        if ( is_array( $last_error ) && !empty( $last_error['message'] ) ) {
            echo ' <span class="codes-error-badge" title="' . esc_attr( $last_error['message'] ) . '">' . esc_html( ( !empty( $last_error['auto_paused'] ) ? __( 'Paused: Error', 'custom-codes' ) : __( 'Syntax Error', 'custom-codes' ) ) ) . '</span>';
        }
        // Append the description.
        $post_excerpt = get_post( $post_ID )->post_excerpt;
        echo '<br><small class="description" style="' . (( empty( $post_excerpt ) ? 'opacity: 0.6; font-style: italic;' : '' )) . '">';
        if ( empty( $post_excerpt ) ) {
            esc_html_e( 'No description', 'custom-codes' );
        } else {
            echo esc_html( $post_excerpt );
        }
        echo '</small>';
    } elseif ( 'location' === $column ) {
        $location = get_post_meta( $post_ID, '_codes_location', true );
        echo '<div class="codes-location-column">';
        $location_icon = '';
        $location_text = __( 'Other', 'custom-codes' );
        // Prepend Icons.
        if ( 'frontend' === $location ) {
            $location_icon = $wp_filesystem->get_contents( CODES_PLUGIN_DIR . '/assets/image/icon-welcome-widgets-menus.svg' );
            $location_text = __( 'Frontend', 'custom-codes' );
        } elseif ( 'backend' === $location ) {
            global $wp_roles;
            $location_icon = $wp_filesystem->get_contents( CODES_PLUGIN_DIR . '/assets/image/icon-wordpress.svg' );
            $location_text = __( 'Backend', 'custom-codes' );
            // Append admin roles.
            $roles_text = __( 'All roles', 'custom-codes' );
            $admin_roles = get_post_meta( $post_ID, '_codes_adminroles', true );
            if ( is_array( $admin_roles ) && count( $admin_roles ) > 0 ) {
                foreach ( $admin_roles as $key => $role ) {
                    if ( isset( $wp_roles->roles[$role] ) ) {
                        $admin_roles[$key] = translate_user_role( $wp_roles->roles[$role]['name'] );
                    }
                }
                $roles_text = implode( ', ', $admin_roles );
            }
            $location_text .= ' (' . esc_html( $roles_text ) . ')';
        } elseif ( 'login' === $location ) {
            $location_icon = $wp_filesystem->get_contents( CODES_PLUGIN_DIR . '/assets/image/icon-admin-network.svg' );
            $location_text = __( 'Login', 'custom-codes' );
        } elseif ( 'everywhere' === $location ) {
            $location_icon = $wp_filesystem->get_contents( CODES_PLUGIN_DIR . '/assets/image/icon-globe.svg' );
            $location_text = __( 'Everywhere', 'custom-codes' );
        } elseif ( 'nowhere' === $location ) {
            $location_icon = $wp_filesystem->get_contents( CODES_PLUGIN_DIR . '/assets/image/icon-hidden.svg' );
            $location_text = __( 'Nowhere', 'custom-codes' );
        }
        echo wp_kses( $location_icon, codes_svg_args() ) . ' ' . esc_html( $location_text );
        echo '</div>';
    } elseif ( 'menu_order' === $column ) {
        echo intval( get_post( $post_ID )->menu_order );
    }
}

add_action(
    'manage_custom-code_posts_custom_column',
    'codes_column_content',
    10,
    2
);
/**
 * Sortable order column.
 */
function codes_sortable_columns() {
    return array(
        'title'      => 'title',
        'menu_order' => 'menu_order',
        'date'       => 'date',
    );
}

add_filter( 'manage_edit-custom-code_sortable_columns', 'codes_sortable_columns' );
/**
 * Sortable menu order column.
 */
function codes_edit_columns_load() {
    add_filter( 'request', function ( $vars ) {
        if ( isset( $vars['post_type'] ) && 'custom-code' === $vars['post_type'] && isset( $vars['orderby'] ) ) {
            if ( 'menu_order' === $vars['orderby'] ) {
                $vars = array_merge( $vars, array(
                    'orderby' => 'menu_order',
                ) );
            }
        }
        return $vars;
    } );
}

add_action( 'load-edit.php', 'codes_edit_columns_load' );
/**
 * SVG alignment.
 */
function codes_admin_columns_svg_alignment() {
    $screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
    if ( !$screen || 'edit-custom-code' !== $screen->id ) {
        return;
    }
    ?>
	<style>
		.codes-location-column > svg { width: 16px; height: 16px; vertical-align: text-bottom; }
		.codes-error-badge { display: inline-block; margin-left: 6px; padding: 1px 6px; border-radius: 3px; background: #fcf0f1; color: #b32d2e; border: 1px solid #f0b7b8; font-size: 11px; font-weight: 600; vertical-align: middle; }
		.codes-conditional-badge { display: inline-block; margin-left: 5px; padding: 1px 6px; border-radius: 3px; background: #f0f0f1; color: #50575e; border: 1px solid #dcdcde; font-size: 11px; font-weight: 500; vertical-align: middle; }
		.codes-list-shortcode { display: inline-block; margin-top: 4px; cursor: pointer; font-size: 11px; user-select: all; }
		.codes-list-shortcode:hover { background: #f0f6fc; color: #135e96; }
		body.post-type-custom-code select:not([multiple]) {
			-webkit-appearance: none;
			-moz-appearance: none;
			appearance: none;
		}
		body.post-type-custom-code select:not([multiple])::picker-icon {
			display: none;
		}
	</style>
	<?php 
}

add_action( 'admin_head', 'codes_admin_columns_svg_alignment' );
/**
 * Add "Browse 90 Templates" page title button and click-to-copy shortcode handler on All Codes screen.
 */
function codes_admin_list_table_enhancements() {
    $screen = ( function_exists( 'get_current_screen' ) ? get_current_screen() : null );
    if ( !$screen || 'edit-custom-code' !== $screen->id ) {
        return;
    }
    $library_url = admin_url( 'edit.php?post_type=custom-code&page=codes-library' );
    $library_label = __( 'Browse 90 Templates', 'custom-codes' );
    $copied_label = __( 'Copied!', 'custom-codes' );
    ?>
	<script>
		jQuery(function($) {
			var $addNew = $('.wrap .page-title-action').first();
			if ($addNew.length && !$('.codes-browse-templates-action').length) {
				$('<a href="<?php 
    echo esc_url( $library_url );
    ?>" class="page-title-action codes-browse-templates-action"><?php 
    echo esc_js( $library_label );
    ?></a>').insertAfter($addNew);
			}
			$(document).on('click', '.codes-list-shortcode', function() {
				var $el = $(this);
				var val = $el.data('shortcode');
				if (!val) return;
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(val);
				} else {
					var $tmp = $('<input>').val(val).appendTo('body').trigger('select');
					document.execCommand('copy');
					$tmp.remove();
				}
				var orig = $el.text();
				$el.text('<?php 
    echo esc_js( $copied_label );
    ?>');
				setTimeout(function() { $el.text(orig); }, 1400);
			});
		});
	</script>
	<?php 
}

add_action( 'admin_footer-edit.php', 'codes_admin_list_table_enhancements' );
/**
 * Duplicate Quick Action Link.
 *
 * @param array  $actions Actions data.
 * @param object $post    Returns the global post object.
 */
function codes_duplicate_code_link(  $actions, $post  ) {
    if ( 'custom-code' !== $post->post_type || !current_user_can( 'manage_options' ) ) {
        return $actions;
    }
    $url = wp_nonce_url( add_query_arg( array(
        'action' => 'codes_duplicate_as_draft',
        'post'   => $post->ID,
    ), 'admin.php' ), 'duplicate-post_' . $post->ID );
    $actions['duplicate'] = '<a href="' . $url . '" title="Duplicate this code" rel="permalink">Duplicate</a>';
    return $actions;
}

add_filter(
    'post_row_actions',
    'codes_duplicate_code_link',
    10,
    2
);
/**
 * Create post duplicate as a draft and redirect to the edit post screen
 */
function codes_duplicate_as_draft() {
    if ( !current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'Insufficient permissions.', 'custom-codes' ), 403 );
    }
    // Post ID check.
    if ( !isset( $_GET['post'] ) || !is_numeric( $_GET['post'] ) ) {
        wp_die( 'No code to duplicate has been provided!' );
    }
    $post_ID = absint( $_GET['post'] );
    // Nonce check.
    if ( !isset( $_GET['_wpnonce'] ) ) {
        wp_die( 'No nonce provided!' );
    }
    // Nonce verification.
    $nonce = sanitize_key( $_GET['_wpnonce'] );
    if ( !wp_verify_nonce( $nonce, 'duplicate-post_' . $post_ID ) ) {
        wp_die( 'Nonce not verified!' );
    }
    // Post check.
    $post = get_post( $post_ID );
    if ( !$post || 'custom-code' !== $post->post_type ) {
        wp_die( 'Code not found!' );
    }
    // Insert the new post.
    $new_post_id = wp_insert_post( array(
        'post_status'  => 'draft',
        'post_title'   => sprintf( 
            /* translators: 1: Code Title */
            __( 'Copy of %1$s', 'custom-codes' ),
            $post->post_title
         ),
        'post_name'    => $post->post_name,
        'post_excerpt' => $post->post_excerpt,
        'post_author'  => wp_get_current_user()->ID,
        'post_type'    => $post->post_type,
        'menu_order'   => $post->menu_order,
    ) );
    if ( !$new_post_id ) {
        wp_die( 'Draft could not be created!' );
    }
    // Apply the code categories.
    $taxonomies = get_object_taxonomies( get_post_type( $post ) );
    if ( $taxonomies ) {
        foreach ( $taxonomies as $taxonomy ) {
            $post_terms = wp_get_object_terms( $post_ID, $taxonomy, array(
                'fields' => 'slugs',
            ) );
            wp_set_object_terms(
                $new_post_id,
                $post_terms,
                $taxonomy,
                false
            );
        }
    }
    // Apply all the meta info.
    $post_meta_keys = get_post_custom_keys( $post_ID );
    if ( $post_meta_keys ) {
        $meta_blacklist = array();
        $meta_blacklist[] = '_edit_lock';
        // Edit lock.
        $meta_blacklist[] = '_edit_last';
        // Edit lock.
        $meta_blacklist[] = '_dp_is_rewrite_republish_copy';
        $meta_blacklist[] = '_dp_has_rewrite_republish_copy';
        $meta_keys = array_diff( $post_meta_keys, $meta_blacklist );
        foreach ( $meta_keys as $meta_key ) {
            $meta_values = get_post_custom_values( $meta_key, $post_ID );
            foreach ( $meta_values as $meta_value ) {
                $meta_value = maybe_unserialize( $meta_value );
                add_post_meta( $new_post_id, $meta_key, wp_slash( $meta_value ) );
            }
        }
    }
    // Find and copy the saved codes.
    global $wp_filesystem;
    $code_files = glob( CODES_FOLDER_DIR . "{$post_ID}-*.*" );
    foreach ( ( $code_files ? $code_files : array() ) as $file ) {
        $new_file = dirname( $file ) . '/' . preg_replace( '/^' . $post_ID . '-/', $new_post_id . '-', basename( $file ) );
        if ( $wp_filesystem ) {
            $wp_filesystem->copy( $file, $new_file, true );
        }
    }
    // Redirect to the edit post screen for the new draft.
    wp_safe_redirect( add_query_arg( array(
        'action' => 'edit',
        'post'   => $new_post_id,
    ), admin_url( 'post.php' ) ) );
    exit;
}

add_action( 'admin_action_codes_duplicate_as_draft', 'codes_duplicate_as_draft' );