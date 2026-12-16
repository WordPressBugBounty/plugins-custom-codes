<?php

/**
 * Curated Local Embedded Snippet Library (Free + PRO).
 *
 * @since   3.0.0
 * @package Custom_Codes
 */
defined( 'ABSPATH' ) || die( 'No script kiddies please!' );
/**
 * Register the Snippet Library submenu under Codes.
 */
function codes_library_menu() {
    add_submenu_page(
        'edit.php?post_type=custom-code',
        __( 'Snippet Library', 'custom-codes' ),
        __( 'Snippet Library', 'custom-codes' ),
        'manage_options',
        'codes-library',
        'codes_library_page'
    );
}

add_action( 'admin_menu', 'codes_library_menu' );
/**
 * Enqueue shared header/layout CSS on the Snippet Library page.
 *
 * @param string $hook Current admin screen hook suffix.
 */
function codes_library_styles(  $hook  ) {
    if ( 'custom-code_page_codes-library' !== $hook ) {
        return;
    }
    wp_enqueue_style(
        'codes_settings_styles',
        CODES_PLUGIN_URL . 'assets/style/settings.css',
        null,
        CODES_VERSION
    );
}

add_action( 'admin_enqueue_scripts', 'codes_library_styles' );
/**
 * Load all snippet metadata entries from snippets-free.json.
 *
 * @return array
 */
function codes_get_library_snippets() {
    global $wp_filesystem;
    $file = CODES_PLUGIN_DIR . '/assets/data/snippets-free.json';
    if ( !file_exists( $file ) || !$wp_filesystem ) {
        return array();
    }
    $decoded = json_decode( (string) $wp_filesystem->get_contents( $file ), true );
    return ( is_array( $decoded ) ? $decoded : array() );
}

/**
 * Find a single snippet definition by ID.
 *
 * @param string $snippet_id Snippet slug ID.
 * @return array|null
 */
function codes_find_library_snippet(  $snippet_id  ) {
    $snippet_id = sanitize_key( (string) $snippet_id );
    if ( '' === $snippet_id ) {
        return null;
    }
    foreach ( codes_get_library_snippets() as $item ) {
        if ( isset( $item['id'] ) && sanitize_key( (string) $item['id'] ) === $snippet_id ) {
            return $item;
        }
    }
    return null;
}

/**
 * Create a new draft custom-code post from a snippet template and compile its files.
 *
 * @param array $snippet Complete snippet payload including 'code'.
 * @return int|\WP_Error Created post ID or WP_Error on failure.
 */
function codes_create_post_from_snippet(  $snippet  ) {
    if ( !is_array( $snippet ) || empty( $snippet['language'] ) || !isset( $snippet['code'] ) ) {
        return new WP_Error('invalid_snippet', __( 'Invalid snippet template.', 'custom-codes' ));
    }
    $title = ( isset( $snippet['title'] ) ? sanitize_text_field( (string) $snippet['title'] ) : __( 'Library Snippet', 'custom-codes' ) );
    $excerpt = ( isset( $snippet['description'] ) ? sanitize_textarea_field( (string) $snippet['description'] ) : '' );
    $language = sanitize_key( (string) $snippet['language'] );
    $location = ( isset( $snippet['location'] ) ? sanitize_key( (string) $snippet['location'] ) : 'frontend' );
    $editor_id = ( !empty( $snippet['editor_id'] ) ? sanitize_key( (string) $snippet['editor_id'] ) : "{$language}-default" );
    $code = (string) $snippet['code'];
    if ( 'php' === $language ) {
        $check = codes_validate_php_syntax( $code );
        if ( !$check['valid'] ) {
            return new WP_Error('invalid_php', $check['message']);
        }
    }
    $post_id = wp_insert_post( array(
        'post_type'    => 'custom-code',
        'post_status'  => 'draft',
        'post_title'   => $title,
        'post_excerpt' => $excerpt,
        'post_author'  => get_current_user_id(),
    ) );
    if ( !$post_id || is_wp_error( $post_id ) ) {
        return ( is_wp_error( $post_id ) ? $post_id : new WP_Error('insert_failed', __( 'Could not create snippet post.', 'custom-codes' )) );
    }
    update_post_meta( $post_id, '_codes_language', $language );
    update_post_meta( $post_id, '_codes_location', $location );
    $use_breakpoints = ( 0 === substr_compare( $editor_id, '-default', -8 ) && in_array( $language, array(
        'css',
        'scss',
        'less',
        'styl'
    ), true ) ? '0' : '1' );
    update_post_meta( $post_id, '_codes_show_breakpoints', $use_breakpoints );
    if ( 'auto_insert' === $location && !empty( $snippet['auto_insert'] ) ) {
        update_post_meta( $post_id, '_codes_auto_insert', sanitize_key( (string) $snippet['auto_insert'] ) );
        update_post_meta( $post_id, '_codes_insert_paragraph', ( isset( $snippet['insert_paragraph'] ) ? max( 1, absint( $snippet['insert_paragraph'] ) ) : 2 ) );
    }
    $write_result = codes_write_and_compile_editors(
        $post_id,
        $language,
        array(
            $editor_id => $code,
        ),
        array()
    );
    if ( !empty( $write_result['errors'] ) ) {
        wp_delete_post( $post_id, true );
        return new WP_Error('compile_failed', implode( ' ', $write_result['errors'] ));
    }
    update_post_meta( $post_id, '_codes_savecount', 1 );
    return $post_id;
}

/**
 * AJAX handler: import a library template as a new draft custom-code post.
 */
function codes_ajax_import_snippet() {
    global $wp_filesystem;
    check_ajax_referer( 'codes_library_nonce', 'nonce' );
    if ( !current_user_can( 'manage_options' ) ) {
        wp_send_json_error( array(
            'message' => __( 'Insufficient permissions.', 'custom-codes' ),
        ), 403 );
    }
    $snippet_id = ( isset( $_POST['snippet_id'] ) ? sanitize_key( wp_unslash( $_POST['snippet_id'] ) ) : '' );
    $snippet = codes_find_library_snippet( $snippet_id );
    if ( !$snippet ) {
        wp_send_json_error( array(
            'message' => __( 'Snippet not found.', 'custom-codes' ),
        ), 404 );
    }
    if ( !empty( $snippet['pro'] ) ) {
        $allowed = false;
        $code = '';
        if ( !$allowed ) {
            wp_send_json_error( array(
                'message' => __( 'An active CodeKit PRO license or 7-day free trial is required for this template.', 'custom-codes' ),
                'code'    => 'pro_required',
            ), 403 );
        }
        $snippet['code'] = $code;
    }
    $post_id = codes_create_post_from_snippet( $snippet );
    if ( is_wp_error( $post_id ) ) {
        wp_send_json_error( array(
            'message' => $post_id->get_error_message(),
        ), 500 );
    }
    wp_send_json_success( array(
        'postId'  => $post_id,
        'editUrl' => get_edit_post_link( $post_id, 'raw' ),
    ) );
}

add_action( 'wp_ajax_codes_import_snippet', 'codes_ajax_import_snippet' );
/**
 * Render the Snippet Library admin page.
 */
function codes_library_page() {
    global $wp_filesystem;
    $snippets = codes_get_library_snippets();
    $can_use_pro = codes_can_use_pro();
    $pro_map = array();
    $cat_counts = array(
        'all'  => count( $snippets ),
        'free' => 0,
    );
    foreach ( $snippets as $snip ) {
        if ( empty( $snip['pro'] ) ) {
            ++$cat_counts['free'];
        }
        $c = ( isset( $snip['category'] ) ? (string) $snip['category'] : '' );
        if ( '' !== $c ) {
            $cat_counts[$c] = ( isset( $cat_counts[$c] ) ? $cat_counts[$c] + 1 : 1 );
        }
    }
    $categories = array(
        'all'         => __( 'All Templates', 'custom-codes' ),
        'free'        => __( 'Free Starter', 'custom-codes' ),
        'woocommerce' => __( 'WooCommerce', 'custom-codes' ),
        'seo'         => __( 'SEO & Schema', 'custom-codes' ),
        'performance' => __( 'Performance', 'custom-codes' ),
        'security'    => __( 'Security & Admin', 'custom-codes' ),
        'css'         => __( 'CSS / SCSS', 'custom-codes' ),
        'js'          => __( 'JavaScript / UI', 'custom-codes' ),
    );
    $location_labels = array(
        'frontend'    => __( 'Frontend', 'custom-codes' ),
        'backend'     => __( 'Admin Area', 'custom-codes' ),
        'login'       => __( 'Login Screen', 'custom-codes' ),
        'everywhere'  => __( 'Everywhere', 'custom-codes' ),
        'auto_insert' => __( 'Auto-Insert', 'custom-codes' ),
        'shortcode'   => __( 'Shortcode', 'custom-codes' ),
    );
    $cta_url = codes_get_pro_cta_url();
    $cta_label = codes_get_pro_cta_label();
    ?>
	<div id="custom-codes-settings" class="wrap codes-library-wrap">

		<div class="codes-header">
			<div class="top">
				<div class="branding">
					<svg class="logo" width="107" height="23" viewBox="0 0 107 23" fill="none" xmlns="http://www.w3.org/2000/svg">
						<path d="M30.1396 17.2931C28.7132 15.8511 28 13.9637 28 11.631C28 9.29835 28.7132 7.41096 30.1396 5.96892C31.566 4.52688 33.3738 3.80585 35.563 3.80585C37.4695 3.80585 39.0866 4.33602 40.4142 5.39634C41.756 6.45667 42.568 7.89164 42.8505 9.70125H39.5457C39.3197 8.76818 38.8537 8.04716 38.1475 7.5382C37.4413 7.01511 36.5798 6.75356 35.563 6.75356C34.2071 6.75356 33.1479 7.19183 32.3852 8.06836C31.6367 8.94485 31.2624 10.1324 31.2624 11.631C31.2624 13.1296 31.6367 14.3172 32.3852 15.1937C33.1479 16.0702 34.2071 16.5085 35.563 16.5085C36.5798 16.5085 37.4413 16.254 38.1475 15.7451C38.8537 15.222 39.3197 14.4939 39.5457 13.5608H42.8505C42.568 15.3704 41.756 16.8054 40.4142 17.8657C39.0866 18.926 37.4695 19.4562 35.563 19.4562C33.3738 19.4562 31.566 18.7352 30.1396 17.2931Z" fill="white"/>
						<path d="M53.8945 17.7597C52.8212 18.8766 51.4159 19.435 49.6788 19.435C47.9415 19.435 46.5364 18.8766 45.463 17.7597C44.3896 16.6287 43.853 15.2503 43.853 13.6244C43.853 11.9986 44.3896 10.6272 45.463 9.51044C46.5364 8.37938 47.9415 7.81387 49.6788 7.81387C51.4159 7.81387 52.8212 8.37938 53.8945 9.51044C54.9678 10.6272 55.5045 11.9986 55.5045 13.6244C55.5045 15.2503 54.9678 16.6287 53.8945 17.7597ZM47.645 11.3129C47.1224 11.8784 46.8612 12.6489 46.8612 13.6244C46.8612 14.5999 47.1224 15.3704 47.645 15.9359C48.1816 16.5014 48.8596 16.7842 49.6788 16.7842C50.4979 16.7842 51.1688 16.5014 51.6913 15.9359C52.228 15.3704 52.4963 14.5999 52.4963 13.6244C52.4963 12.6489 52.228 11.8784 51.6913 11.3129C51.1688 10.7474 50.4979 10.4646 49.6788 10.4646C48.8596 10.4646 48.1816 10.7474 47.645 11.3129Z" fill="white"/>
						<path d="M64.8313 9.25596V3.2757H67.8395V19.1806H65.0643V17.8234C64.3298 18.8979 63.1576 19.4351 61.5476 19.4351C59.9799 19.4351 58.7372 18.8837 57.8191 17.781C56.9011 16.6783 56.4422 15.2928 56.4422 13.6245C56.4422 11.9563 56.9011 10.5708 57.8191 9.46796C58.7372 8.36526 59.9799 7.81389 61.5476 7.81389C62.2821 7.81389 62.9317 7.95527 63.4966 8.23802C64.0756 8.50664 64.5205 8.84594 64.8313 9.25596ZM64.1533 15.8936C64.6618 15.2998 64.916 14.5435 64.916 13.6245C64.916 12.7056 64.6618 11.9492 64.1533 11.3554C63.659 10.7616 63.0024 10.4647 62.1831 10.4647C61.364 10.4647 60.7002 10.7616 60.1918 11.3554C59.6975 11.9492 59.4503 12.7056 59.4503 13.6245C59.4503 14.5435 59.6975 15.2998 60.1918 15.8936C60.7002 16.4874 61.364 16.7843 62.1831 16.7843C63.0024 16.7843 63.659 16.4874 64.1533 15.8936Z" fill="white"/>
						<path d="M80.5029 14.4939H72.4527C72.5517 15.2573 72.8341 15.844 73.3001 16.254C73.7662 16.6499 74.3806 16.8478 75.1432 16.8478C75.6234 16.8478 76.0542 16.7488 76.4355 16.5509C76.8309 16.3389 77.1134 16.0349 77.2829 15.639H80.3123C79.9875 16.7701 79.3449 17.689 78.3845 18.3959C77.4382 19.0886 76.3296 19.435 75.0585 19.435C73.4202 19.435 72.0785 18.8907 71.0334 17.8021C69.9883 16.7135 69.4657 15.3139 69.4657 13.6032C69.4657 11.9491 69.9883 10.5707 71.0334 9.46794C72.0785 8.36524 73.4131 7.81387 75.0374 7.81387C76.6615 7.81387 77.982 8.36524 78.9989 9.46794C80.0299 10.5565 80.5453 11.935 80.5453 13.6032L80.5029 14.4939ZM75.0161 10.2314C74.3382 10.2314 73.7803 10.4222 73.3425 10.804C72.9048 11.1715 72.6223 11.6805 72.4951 12.3308H77.5371C77.4241 11.6946 77.1487 11.1857 76.7109 10.804C76.2731 10.4222 75.7081 10.2314 75.0161 10.2314Z" fill="white"/>
						<path d="M95.8394 19.1805H92.0261L87.7468 12.7125L85.4589 15.2149V19.1805H82.3659V4.12393H85.4589V11.2917L91.5812 4.12393H95.6063L89.8865 10.3798L95.8394 19.1805Z" fill="white"/>
						<path d="M99.2365 6.11735C98.8972 6.45666 98.4597 6.62631 97.9229 6.62631C97.3862 6.62631 96.9486 6.45666 96.6097 6.11735C96.2706 5.77805 96.1012 5.34685 96.1012 4.82376C96.1012 4.30066 96.2706 3.86946 96.6097 3.53016C96.9486 3.17672 97.3862 3 97.9229 3C98.4597 3 98.8972 3.17672 99.2365 3.53016C99.5758 3.86946 99.7445 4.30066 99.7445 4.82376C99.7445 5.34685 99.5758 5.77805 99.2365 6.11735ZM96.419 19.1805V8.06835H99.427V19.1805H96.419Z" fill="white"/>
						<path d="M106.979 16.5086V19.117C106.64 19.2018 106.167 19.2442 105.559 19.2442C103.285 19.2442 102.148 18.1132 102.148 15.8512V10.4435H100.644V8.06836H102.148V5.31152H105.157V8.06836H107V10.4435H105.157V15.5331C105.157 16.2541 105.531 16.6146 106.28 16.6146L106.979 16.5086Z" fill="white"/>
						<path d="M9.2 4.5231H4.59999V18.6578H9.2V23H0V0H9.2V4.5231Z" fill="#D13334"/>
						<path d="M16.5662 0.0595808L8.7619 11.5L16.9495 23H23L14.2048 11.4404L22.4524 0.0595933L16.5662 0.0595808Z" fill="#D13334"/>
					</svg>
					<span class="version"><?php 
    esc_html_e( 'Snippet Library', 'custom-codes' );
    ?> &middot; v<?php 
    echo esc_html( CODES_VERSION );
    ?></span>
				</div>
				<div class="navigation">
					<a href="<?php 
    echo esc_url( admin_url( 'post-new.php?post_type=custom-code' ) );
    ?>"><?php 
    esc_html_e( '+ Blank Code', 'custom-codes' );
    ?></a>
					<a href="<?php 
    echo esc_url( admin_url( 'edit.php?post_type=custom-code&page=settings' ) );
    ?>"><?php 
    esc_html_e( 'Settings', 'custom-codes' );
    ?></a>
				</div>
			</div>
		</div>

		<?php 
    if ( !$can_use_pro ) {
        ?>
			<div class="codes-library-banner">
				<div>
					<strong><?php 
        esc_html_e( '90 Tested Snippets Ready to Import', 'custom-codes' );
        ?></strong>
					<p><?php 
        esc_html_e( 'Use 15 Free Starter templates immediately, or unlock all 75+ WooCommerce, SEO Schema, Performance & Security templates with a 7-day free trial.', 'custom-codes' );
        ?></p>
				</div>
				<a href="<?php 
        echo esc_url( $cta_url );
        ?>" target="_blank" class="button button-primary"><?php 
        echo esc_html( $cta_label );
        ?></a>
			</div>
		<?php 
    }
    ?>

		<div id="codes-library-error" class="notice notice-error inline" style="display:none;max-width:1180px;margin:14px 0 0;"><p></p></div>

		<div class="codes-library-toolbar">
			<div class="codes-library-cats">
				<?php 
    foreach ( $categories as $cat_key => $cat_label ) {
        ?>
					<?php 
        $count = ( isset( $cat_counts[$cat_key] ) ? (int) $cat_counts[$cat_key] : 0 );
        ?>
					<button type="button" class="codes-cat-pill <?php 
        echo ( 'all' === $cat_key ? 'active' : '' );
        ?>" data-cat="<?php 
        echo esc_attr( $cat_key );
        ?>">
						<?php 
        echo esc_html( "{$cat_label} ({$count})" );
        ?>
					</button>
				<?php 
    }
    ?>
			</div>
			<input type="search" id="codes-library-search" placeholder="<?php 
    esc_attr_e( 'Search 90 snippets (WooCommerce, SEO)...', 'custom-codes' );
    ?>">
		</div>

		<div id="codes-library-empty" class="codes-library-empty" style="display:none;">
			<?php 
    esc_html_e( 'No templates match your search or category filter.', 'custom-codes' );
    ?>
		</div>

		<div class="codes-library-grid" id="codes-library-grid">
			<?php 
    foreach ( $snippets as $item ) {
        $snippet_id = ( isset( $item['id'] ) ? (string) $item['id'] : '' );
        $is_pro = !empty( $item['pro'] );
        $locked = $is_pro && !$can_use_pro;
        $lang_label = ( isset( $item['language'] ) ? strtoupper( (string) $item['language'] ) : 'PHP' );
        $loc_key = ( isset( $item['location'] ) ? (string) $item['location'] : 'frontend' );
        $loc_label = ( isset( $location_labels[$loc_key] ) ? $location_labels[$loc_key] : ucfirst( str_replace( '_', ' ', $loc_key ) ) );
        $cat = ( isset( $item['category'] ) ? (string) $item['category'] : '' );
        $tags = ( isset( $item['tags'] ) && is_array( $item['tags'] ) ? implode( ' ', $item['tags'] ) : '' );
        $code_body = '';
        if ( !$is_pro && isset( $item['code'] ) ) {
            $code_body = (string) $item['code'];
        } elseif ( $can_use_pro && isset( $pro_map[$snippet_id]['code'] ) ) {
            $code_body = (string) $pro_map[$snippet_id]['code'];
        } elseif ( isset( $item['preview'] ) ) {
            $code_body = (string) $item['preview'];
        }
        ?>
				<div
					class="codes-snippet-card <?php 
        echo ( $locked ? 'is-locked' : '' );
        ?>"
					data-cat="<?php 
        echo esc_attr( $cat );
        ?>"
					data-pro="<?php 
        echo ( $is_pro ? '1' : '0' );
        ?>"
					data-search="<?php 
        echo esc_attr( strtolower( $item['title'] . ' ' . $item['description'] . ' ' . $lang_label . ' ' . $loc_label . ' ' . $tags ) );
        ?>"
				>
					<div class="codes-snippet-meta">
						<div class="codes-snippet-badges-left">
							<span class="codes-lang-badge"><?php 
        echo esc_html( $lang_label );
        ?></span>
							<span class="codes-loc-badge"><?php 
        echo esc_html( $loc_label );
        ?></span>
						</div>
						<?php 
        if ( $is_pro ) {
            ?>
							<span class="codes-tier-badge is-pro">PRO</span>
						<?php 
        } else {
            ?>
							<span class="codes-tier-badge is-free"><?php 
            esc_html_e( 'Free', 'custom-codes' );
            ?></span>
						<?php 
        }
        ?>
					</div>
					<h3><?php 
        echo esc_html( $item['title'] );
        ?></h3>
					<p><?php 
        echo esc_html( $item['description'] );
        ?></p>
					<div class="codes-snippet-actions">
						<button
							type="button"
							class="button codes-preview-btn"
							data-title="<?php 
        echo esc_attr( $item['title'] );
        ?>"
							data-desc="<?php 
        echo esc_attr( $item['description'] );
        ?>"
							data-code="<?php 
        echo esc_attr( $code_body );
        ?>"
							data-locked="<?php 
        echo ( $locked ? '1' : '0' );
        ?>"
							data-id="<?php 
        echo esc_attr( $snippet_id );
        ?>"
						><?php 
        esc_html_e( 'Preview', 'custom-codes' );
        ?></button>
						<?php 
        if ( $locked ) {
            ?>
							<a href="<?php 
            echo esc_url( $cta_url );
            ?>" target="_blank" class="button"><?php 
            esc_html_e( 'Unlock PRO', 'custom-codes' );
            ?></a>
						<?php 
        } else {
            ?>
							<button type="button" class="button button-primary codes-use-snippet-btn" data-id="<?php 
            echo esc_attr( $snippet_id );
            ?>"><?php 
            esc_html_e( 'Use Snippet', 'custom-codes' );
            ?></button>
						<?php 
        }
        ?>
					</div>
				</div>
			<?php 
    }
    ?>
		</div>

		<div id="codes-library-modal" class="codes-lib-modal-backdrop" style="display:none;">
			<div class="codes-lib-modal">
				<div class="codes-lib-modal-head">
					<h3 id="codes-lib-modal-title"></h3>
					<button type="button" id="codes-lib-modal-close">&times;</button>
				</div>
				<p id="codes-lib-modal-desc"></p>
				<div class="codes-lib-code-wrap">
					<pre id="codes-lib-modal-code"></pre>
					<div id="codes-lib-modal-lock" class="codes-lib-modal-lock" style="display:none;">
						<p><?php 
    esc_html_e( 'Unlock all 75+ WooCommerce, SEO, Performance & Security templates with a 7-day free trial (no card required).', 'custom-codes' );
    ?></p>
						<a href="<?php 
    echo esc_url( $cta_url );
    ?>" target="_blank" class="button button-primary"><?php 
    echo esc_html( $cta_label );
    ?></a>
					</div>
				</div>
				<div class="codes-lib-modal-foot">
					<button type="button" class="button" id="codes-lib-modal-cancel"><?php 
    esc_html_e( 'Close', 'custom-codes' );
    ?></button>
					<button type="button" class="button button-primary" id="codes-lib-modal-use" style="display:none;"><?php 
    esc_html_e( 'Create Draft & Edit', 'custom-codes' );
    ?></button>
				</div>
			</div>
		</div>

	</div>

	<script>
		jQuery(function($) {
			var nonce = '<?php 
    echo esc_js( wp_create_nonce( 'codes_library_nonce' ) );
    ?>';
			var activeCat = 'all';
			var currentSnippetId = '';

			function showLibraryError(msg) {
				var $err = $('#codes-library-error');
				$err.find('p').text(msg);
				$err.show();
			}

			function filterLibrary() {
				var q = ($('#codes-library-search').val() || '').toLowerCase().trim();
				var visible = 0;
				$('.codes-snippet-card').each(function() {
					var $card = $(this);
					var cat = String($card.data('cat'));
					var isPro = String($card.data('pro')) === '1';
					var hay = String($card.data('search') || '');
					var catMatch = activeCat === 'all' || (activeCat === 'free' ? !isPro : cat === activeCat);
					var qMatch = !q || hay.indexOf(q) !== -1;
					var show = catMatch && qMatch;
					$card.toggle(show);
					if (show) visible++;
				});
				$('#codes-library-empty').toggle(visible === 0);
			}

			$('.codes-cat-pill').on('click', function() {
				$('.codes-cat-pill').removeClass('active');
				$(this).addClass('active');
				activeCat = $(this).data('cat');
				filterLibrary();
			});

			$('#codes-library-search').on('input', filterLibrary);

			function importSnippet(snippetId, $btn) {
				if (!snippetId) return;
				$('#codes-library-error').hide();
				var origText = $btn.text();
				$btn.prop('disabled', true).text('<?php 
    echo esc_js( __( 'Creating...', 'custom-codes' ) );
    ?>');
				$.post(ajaxurl, {
					action: 'codes_import_snippet',
					nonce: nonce,
					snippet_id: snippetId
				}).done(function(res) {
					if (res && res.success && res.data && res.data.editUrl) {
						window.location.href = res.data.editUrl;
					} else {
						showLibraryError((res && res.data && res.data.message) || '<?php 
    echo esc_js( __( 'Could not import snippet.', 'custom-codes' ) );
    ?>');
						$btn.prop('disabled', false).text(origText);
					}
				}).fail(function(xhr) {
					var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
					showLibraryError(msg || '<?php 
    echo esc_js( __( 'Could not import snippet.', 'custom-codes' ) );
    ?>');
					$btn.prop('disabled', false).text(origText);
				});
			}

			$('.codes-use-snippet-btn').on('click', function() {
				importSnippet($(this).data('id'), $(this));
			});

			$('.codes-preview-btn').on('click', function() {
				var $btn = $(this);
				var locked = String($btn.data('locked')) === '1';
				currentSnippetId = $btn.data('id');
				$('#codes-lib-modal-title').text($btn.data('title'));
				$('#codes-lib-modal-desc').text($btn.data('desc'));
				$('#codes-lib-modal-code').text($btn.data('code'));
				$('#codes-lib-modal-lock').toggle(locked);
				$('#codes-lib-modal-use').toggle(!locked);
				$('#codes-library-modal').fadeIn(120);
			});

			function closeModal() {
				$('#codes-library-modal').fadeOut(100);
			}

			$('#codes-lib-modal-close, #codes-lib-modal-cancel').on('click', closeModal);
			$('#codes-library-modal').on('click', function(e) {
				if (e.target === this) closeModal();
			});
			$(document).on('keydown', function(e) {
				if (e.key === 'Escape' && $('#codes-library-modal').is(':visible')) {
					closeModal();
				}
			});

			$('#codes-lib-modal-use').on('click', function() {
				importSnippet(currentSnippetId, $(this));
			});
		});
	</script>
	<?php 
}
