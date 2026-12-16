<?php

/**
 * Helper functions.
 *
 * @since   2.0.0
 * @package Custom_Codes
 */
defined( 'ABSPATH' ) || die( 'No script kiddies please!' );
/**
 * Debug info hider.
 */
function codes_hide_debug_info() {
    if ( CODES_DEBUG ) {
        return;
    }
    ?>
	<style> .codes-debug { display: none; }</style>
	<?php 
}

add_action( 'admin_head', 'codes_hide_debug_info' );
/**
 * Check whether the current installation has an active PRO license or trial.
 *
 * @return bool
 */
function codes_can_use_pro() {
    return function_exists( 'codes_fs' ) && codes_fs()->can_use_premium_code();
}

/**
 * Check whether the site has the PRO build installed or a previously stored license without active PRO access.
 *
 * @return bool
 */
function codes_is_expired_pro() {
    if ( !function_exists( 'codes_fs' ) || codes_fs()->can_use_premium_code() ) {
        return false;
    }
    if ( codes_fs()->is_premium() ) {
        return true;
    }
    return method_exists( codes_fs(), 'has_any_license' ) && codes_fs()->has_any_license();
}

/**
 * Resolve the detailed CodeKit PRO license/trial status for tailored UI messaging.
 *
 * Returns one of:
 * - 'active'           Active paid PRO license (lifetime or auto-renewing).
 * - 'active_cancelled' Active paid PRO license whose recurring subscription was cancelled.
 * - 'trial_active'     Currently inside the 7-day free trial.
 * - 'expired'          Previously licensed site whose license expired.
 * - 'cancelled'        Previously licensed site whose license/subscription was cancelled.
 * - 'unlicensed_pro'   PRO build installed without an active license or trial.
 * - 'trial_ended'      Free install whose 7-day free trial was utilized without purchase.
 * - 'free'             Pure Free install with unused 7-day free trial.
 *
 * When WP_DEBUG is active for an administrator, `?codes_pro_preview=<state>` overrides the
 * rendered state for visual verification without affecting real license checks.
 *
 * @return array{state:string,is_preview:bool,preview_param:string}
 */
function codes_get_pro_license_status() {
    $valid_states = array(
        'active',
        'active_cancelled',
        'trial_active',
        'expired',
        'cancelled',
        'unlicensed_pro',
        'trial_ended',
        'free'
    );
    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && current_user_can( 'manage_options' ) ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only WP_DEBUG admin UI preview toggle.
        $preview = ( isset( $_GET['codes_pro_preview'] ) ? sanitize_key( wp_unslash( $_GET['codes_pro_preview'] ) ) : '' );
        if ( in_array( $preview, $valid_states, true ) ) {
            return array(
                'state'         => $preview,
                'is_preview'    => true,
                'preview_param' => $preview,
            );
        }
    }
    $state = 'free';
    if ( function_exists( 'codes_fs' ) ) {
        $fs = codes_fs();
        $license = ( method_exists( $fs, '_get_license' ) ? $fs->_get_license() : null );
        $subscription = ( is_object( $license ) && !empty( $license->id ) && method_exists( $fs, '_get_subscription' ) ? $fs->_get_subscription( $license->id ) : null );
        $sub_canceled = is_object( $subscription ) && method_exists( $subscription, 'is_canceled' ) && $subscription->is_canceled();
        if ( $fs->can_use_premium_code() ) {
            if ( $fs->is_trial() ) {
                $state = 'trial_active';
            } elseif ( $sub_canceled && is_object( $license ) && method_exists( $license, 'is_lifetime' ) && !$license->is_lifetime() ) {
                $state = 'active_cancelled';
            } else {
                $state = 'active';
            }
        } elseif ( is_object( $license ) ) {
            if ( !empty( $license->is_cancelled ) || $sub_canceled ) {
                $state = 'cancelled';
            } elseif ( method_exists( $license, 'is_expired' ) && $license->is_expired() ) {
                $state = 'expired';
            } else {
                $state = 'expired';
            }
        } elseif ( method_exists( $fs, 'has_any_license' ) && $fs->has_any_license() ) {
            $state = 'expired';
        } elseif ( $fs->is_premium() ) {
            $state = 'unlicensed_pro';
        } elseif ( method_exists( $fs, 'is_trial_utilized' ) && $fs->is_trial_utilized() ) {
            $state = 'trial_ended';
        }
    }
    return array(
        'state'         => $state,
        'is_preview'    => false,
        'preview_param' => '',
    );
}

/**
 * Return the primary PRO CTA URL (7-day no-card trial if unused, otherwise pricing page).
 *
 * @return string
 */
function codes_get_pro_cta_url() {
    if ( !function_exists( 'codes_fs' ) ) {
        return 'https://www.codekitwp.com/pricing/';
    }
    return ( !codes_fs()->is_trial_utilized() ? codes_fs()->get_trial_url() : codes_fs()->get_upgrade_url() );
}

/**
 * Return the primary PRO CTA label matching trial eligibility.
 *
 * @return string
 */
function codes_get_pro_cta_label() {
    if ( function_exists( 'codes_fs' ) && !codes_fs()->is_trial_utilized() ) {
        return __( 'Start 7-Day Free Trial', 'custom-codes' );
    }
    return __( 'Upgrade to PRO', 'custom-codes' );
}

/**
 * Register temporary hidden CPT submenu when Freemius redirects to `?post_type=custom-code&page=custom-codes`.
 *
 * Freemius SDK's pricing app rewrites `page=custom-codes-account` to `page=custom-codes` when trial
 * starts prior to site opt-in. Registering this hook only on that request lets `user_can_access_admin_page()`
 * pass so Freemius's `admin_init` sync action runs before redirecting safely.
 */
function codes_register_freemius_sync_fallback_page() {
    if ( !is_admin() || !current_user_can( 'manage_options' ) ) {
        return;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query parameter guard for Freemius CPT sync redirect.
    $post_type = ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '' );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query parameter guard for Freemius CPT sync redirect.
    $page = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' );
    if ( 'custom-code' === $post_type && 'custom-codes' === $page ) {
        add_submenu_page(
            'edit.php?post_type=custom-code',
            __( 'CodeKit', 'custom-codes' ),
            __( 'CodeKit', 'custom-codes' ),
            'manage_options',
            'custom-codes',
            '__return_null'
        );
    }
}

add_action( 'admin_menu', 'codes_register_freemius_sync_fallback_page', 999 );
/**
 * Redirect Freemius CPT post-trial sync URL (`?post_type=custom-code&page=custom-codes`) cleanly.
 */
function codes_fix_freemius_cpt_sync_redirect() {
    if ( !is_admin() || !current_user_can( 'manage_options' ) ) {
        return;
    }
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query parameter guard after Freemius admin_init action.
    $post_type = ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '' );
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query parameter guard after Freemius admin_init action.
    $page = ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' );
    if ( 'custom-code' !== $post_type || 'custom-codes' !== $page ) {
        return;
    }
    $target = ( function_exists( 'codes_fs' ) && codes_fs()->is_registered() ? codes_fs()->get_account_url() : admin_url( 'edit.php?post_type=custom-code' ) );
    wp_safe_redirect( $target );
    exit;
}

add_action( 'admin_init', 'codes_fix_freemius_cpt_sync_redirect', 99 );
/**
 * Build a pre-filled Priority Support mailto URI with non-secret license/site context.
 *
 * @return string
 */
function codes_get_priority_support_mailto() {
    $host = wp_parse_url( home_url(), PHP_URL_HOST );
    $host = ( $host ? $host : home_url() );
    $license_id = 0;
    $site_id = 0;
    if ( function_exists( 'codes_fs' ) ) {
        $fs = codes_fs();
        if ( method_exists( $fs, '_get_license' ) ) {
            $license = $fs->_get_license();
            if ( is_object( $license ) && !empty( $license->id ) ) {
                $license_id = absint( $license->id );
            }
        }
        if ( method_exists( $fs, 'get_site' ) ) {
            $site = $fs->get_site();
            if ( is_object( $site ) && !empty( $site->id ) ) {
                $site_id = absint( $site->id );
            }
        }
    }
    $subject_parts = array();
    if ( $license_id ) {
        $subject_parts[] = 'License #' . $license_id;
    }
    $subject_parts[] = $host;
    $subject = sprintf( 'CodeKit PRO Support [%s]', implode( ' | ', $subject_parts ) );
    $body_lines = array(
        '',
        '',
        '',
        '---',
        'Site: ' . home_url(),
        'License ID: ' . (( $license_id ? $license_id : 'N/A' )),
        'Site ID: ' . (( $site_id ? $site_id : 'N/A' )),
        'CodeKit: ' . CODES_VERSION,
        'WordPress: ' . get_bloginfo( 'version' ),
        'PHP: ' . PHP_VERSION
    );
    return 'mailto:support@codekitwp.com?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( implode( "\n", $body_lines ) );
}

/**
 * Prevent Freemius pricing carousel from clipping the 3rd (Unlimited) tier on ~1046px viewports.
 */
function codes_fix_pricing_page_layout() {
    if ( !function_exists( 'get_current_screen' ) ) {
        return;
    }
    $screen = get_current_screen();
    if ( !$screen || 'custom-code_page_custom-codes-pricing' !== $screen->id ) {
        return;
    }
    ?>
	<style>
		@media screen and (min-width: 783px) {
			#fs_pricing_app .fs-section--packages .fs-packages-nav {
				overflow: visible !important;
			}
			#fs_pricing_app .fs-section--packages .fs-packages-nav:before,
			#fs_pricing_app .fs-section--packages .fs-packages-nav:after,
			#fs_pricing_app .fs-section--packages .fs-next-package,
			#fs_pricing_app .fs-section--packages .fs-prev-package {
				display: none !important;
			}
			#fs_pricing_app .fs-section--packages .fs-packages {
				width: 100% !important;
				max-width: 1020px !important;
				left: 0 !important;
				right: 0 !important;
				display: flex !important;
				justify-content: center !important;
			}
			#fs_pricing_app .fs-section--packages .fs-packages .fs-package {
				width: auto !important;
				flex: 1 1 0 !important;
				min-width: 240px !important;
				max-width: 330px !important;
			}
		}
	</style>
	<?php 
}

add_action( 'admin_head', 'codes_fix_pricing_page_layout' );
/**
 * Hide notification label.
 */
function codes_hide_notification_label() {
    ?>
	<style> .fs-slug-custom-codes > .fs-plugin-title { display: none; }</style>
	<?php 
}

add_action( 'admin_head', 'codes_hide_notification_label' );
/**
 * Respond as JSON
 *
 * @param array $data Data to return.
 */
function codes_respond(  $data  ) {
    header( 'Content-type: application/json' );
    die( wp_json_encode( $data ) );
}

/**
 * Last edited text.
 *
 * @param object $post Post object.
 */
function codes_last_edited_text(  $post  ) {
    if ( 'auto-draft' !== $post->post_status ) {
        $last_user = get_userdata( get_post_meta( $post->ID, '_edit_last', true ) );
        if ( $last_user ) {
            return sprintf(
                /* translators: 1: Name of most recent post author, 2: Post edited date, 3: Post edited time. */
                __( 'Last edited by %1$s on %2$s at %3$s', 'custom-codes' ),
                esc_html( $last_user->display_name ),
                mysql2date( __( 'F j, Y', 'custom-codes' ), $post->post_modified ),
                mysql2date( __( 'g:i a', 'custom-codes' ), $post->post_modified )
            );
        }
        return sprintf( 
            /* translators: 1: Post edited date, 2: Post edited time. */
            __( 'Last edited on %1$s at %2$s', 'custom-codes' ),
            mysql2date( __( 'F j, Y', 'custom-codes' ), $post->post_modified ),
            mysql2date( __( 'g:i a', 'custom-codes' ), $post->post_modified )
         );
    }
    return '';
}

/**
 * Chmod check.
 *
 * @param string $dir Directory path.
 */
function codes_chmod_check(  $dir  ) {
    if ( !file_exists( $dir ) ) {
        return 0;
    }
    return intval( decoct( fileperms( $dir ) & 0777 ) );
}

/**
 * File executable check.
 *
 * @param string $dir Directory path.
 */
function codes_is_executable(  $dir  ) {
    // Do not check directory executability on Windows servers.
    $is_executable = ( strtoupper( substr( PHP_OS, 0, 3 ) ) === 'WIN' ? true : is_executable( $dir ) );
    if ( !$is_executable || substr( strval( codes_chmod_check( $dir ) ), 0, 1 ) !== '5' && substr( strval( codes_chmod_check( $dir ) ), 0, 1 ) !== '7' ) {
        return false;
    }
    return true;
}

/**
 * File readable check.
 *
 * @param string $dir Directory path.
 */
function codes_is_readable(  $dir  ) {
    if ( is_dir( $dir ) && codes_chmod_check( $dir ) < 500 || (!is_readable( $dir ) || codes_chmod_check( $dir ) < 400) ) {
        return false;
    }
    return true;
}

/**
 * File writeable check.
 *
 * @param string $dir Directory path.
 */
function codes_is_writable(  $dir  ) {
    if ( is_dir( $dir ) && codes_chmod_check( $dir ) < 600 || (!wp_is_writable( $dir ) || codes_chmod_check( $dir ) < 600 || !codes_is_readable( $dir )) ) {
        return false;
    }
    return true;
}

/**
 * Process timer start.
 */
function codes_process_timer_start() {
    global $codes_starttime;
    $codes_starttime = gettimeofday();
    // RETRIEVE SECONDS AND MICROSECONDS (ONE MILLIONTH OF A SECOND).
    // CONVERT MICROSECONDS TO SECONDS AND ADD TO RETRIEVED SECONDS.
    // MULTIPLY BY 1000 TO GET MILLISECONDS.
    $codes_starttime = 1000 * ($codes_starttime['sec'] + $codes_starttime['usec'] / 1000000);
}

/**
 * Process timer finish.
 */
function codes_process_timer_finish() {
    global $codes_starttime;
    $timeofday = gettimeofday();
    // RETRIEVE SECONDS AND MICROSECONDS (ONE MILLIONTH OF A SECOND).
    // CONVERT MICROSECONDS TO SECONDS AND ADD TO RETRIEVED SECONDS.
    // MULTIPLY BY 1000 TO GET MILLISECONDS.
    $endtime = 1000 * ($timeofday['sec'] + $timeofday['usec'] / 1000000);
    return round( $endtime - $codes_starttime, 3 ) . ' ms';
}

/**
 * Check current page is login page.
 */
function codes_is_login_page() {
    // Since is_login() is not detecting custom login URLs, we're detecting related included files.
    $filtered_abspath = str_replace( array('\\', '/'), DIRECTORY_SEPARATOR, ABSPATH );
    return in_array( $filtered_abspath . 'wp-login.php', get_included_files(), true ) || in_array( $filtered_abspath . 'wp-register.php', get_included_files(), true ) || isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] || isset( $_SERVER['PHP_SELF'] ) && '/wp-login.php' === $_SERVER['PHP_SELF'];
}

/**
 * SVG Allowed arguments.
 */
function codes_svg_args() {
    return array(
        'svg'      => array(
            'class'           => true,
            'aria-hidden'     => true,
            'aria-labelledby' => true,
            'role'            => true,
            'xmlns'           => true,
            'width'           => true,
            'height'          => true,
            'viewbox'         => true,
            'd'               => true,
            'fill'            => true,
            'fill-rule'       => true,
            'clip-rule'       => true,
            'stroke'          => true,
            'stroke-opacity'  => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
        ),
        'g'        => array(
            'fill' => true,
        ),
        'title'    => array(
            'title' => true,
        ),
        'path'     => array(
            'd'               => true,
            'fill'            => true,
            'fill-rule'       => true,
            'clip-rule'       => true,
            'stroke'          => true,
            'stroke-opacity'  => true,
            'stroke-width'    => true,
            'stroke-linecap'  => true,
            'stroke-linejoin' => true,
        ),
        'polyline' => array(
            'points' => true,
        ),
    );
}

/**
 * Normalize line endings.
 *
 * @param string $text Text.
 */
function codes_normalize_line_endings(  $text  ) {
    // Convert all line-endings to UNIX format.
    $text = str_replace( array("\r\n", "\r", "\n"), "\n", $text );
    return $text;
}

/**
 * Recursive sanization for an array.
 *
 * @param array $arr Array to sanitize.
 */
function codes_recursive_sanitize_text_field(  $arr  ) {
    foreach ( $arr as $key => &$value ) {
        if ( is_array( $value ) ) {
            $value = codes_recursive_sanitize_text_field( $value );
        } else {
            $value = sanitize_text_field( $value );
        }
    }
    return $arr;
}

/**
 * File import string by language.
 *
 * @param string $file_path    File path that will be imported.
 * @param string $lang         Language extension.
 * @param string $file_content Editor file content. This is needed on STYLUS, JS, HTML.
 */
function codes_import_string(  $file_path, $lang, $file_content = null  ) {
    if ( 'css' === $lang ) {
        if ( !empty( $file_content ) ) {
            // Known issue.
            return $file_content;
        }
        return "@import '{$file_path}';";
    }
    if ( 'scss' === $lang ) {
        return "@import '{$file_path}';";
    }
    if ( 'php' === $lang ) {
        $safe_file = basename( (string) $file_path );
        if ( !preg_match( '/^\\d+-[a-z0-9_-]+\\.php$/', $safe_file ) ) {
            return '';
        }
        return "<?php include CODES_FOLDER_DIR . '{$safe_file}'; ?>";
    }
    return $file_content;
}

/**
 * Register plugin admin SVG icons for WordPress 7.2+.
 */
function codes_register_icons() {
    if ( !function_exists( 'wp_is_valid_icon_name' ) || !function_exists( 'wp_register_icon_collection' ) || !function_exists( 'wp_register_icon' ) ) {
        return;
    }
    wp_register_icon_collection( 'custom-codes', array(
        'label'  => __( 'Custom Codes', 'custom-codes' ),
        'public' => false,
    ) );
    wp_register_icon( 'custom-codes/codes', array(
        'label'     => __( 'Codes', 'custom-codes' ),
        'file_path' => CODES_PLUGIN_DIR . '/assets/image/icon-codes-outline.svg',
    ) );
}

add_action( 'init', 'codes_register_icons', 5 );
/**
 * Check whether the WordPress 7.2+ outline SVG admin icon is registered.
 *
 * @return bool True when the inline SVG icon is registered.
 */
function codes_has_wp_svg_icon() {
    return function_exists( 'wp_is_valid_icon_name' ) && class_exists( 'WP_Icons_Registry' ) && WP_Icons_Registry::get_instance()->is_registered( 'custom-codes/codes' );
}
