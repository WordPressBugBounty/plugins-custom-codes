<?php
/**
 * PHP Pre-Save Syntax Validation & Runtime Crash Guard.
 *
 * @since   3.0.0
 * @package Custom_Codes
 */

defined( 'ABSPATH' ) || die( 'No script kiddies please!' );


/**
 * Validate PHP syntax safely without eval() or exec().
 *
 * @param string $code Raw PHP/HTML snippet source.
 * @return array{valid:bool,message?:string,line?:int}
 */
function codes_validate_php_syntax( $code ) {
	if ( ! is_string( $code ) || '' === trim( $code ) || ! function_exists( 'token_get_all' ) ) {
		return array( 'valid' => true );
	}

	$flags = defined( 'TOKEN_PARSE' ) ? TOKEN_PARSE : 0;

	try {
		token_get_all( $code, $flags );
		return array( 'valid' => true );
	} catch ( \Throwable $e ) {
		return array(
			'valid'   => false,
			'message' => $e->getMessage(),
			'line'    => (int) $e->getLine(),
		);
	}
}


/**
 * Record last PHP syntax or runtime error for a code post and optionally auto-pause it.
 *
 * @param int    $post_ID     Custom code post ID.
 * @param string $message     Error message.
 * @param int    $line        Line number where error occurred.
 * @param bool   $auto_paused Whether the post was paused to draft status.
 */
function codes_record_php_error( $post_ID, $message, $line = 0, $auto_paused = false ) {
	global $wpdb;

	$post_ID = absint( $post_ID );
	if ( ! $post_ID ) {
		return;
	}

	update_post_meta(
		$post_ID,
		'_codes_last_error',
		array(
			'message'     => sanitize_text_field( (string) $message ),
			'line'        => absint( $line ),
			'time'        => time(),
			'auto_paused' => (bool) $auto_paused,
		)
	);

	if ( $auto_paused && isset( $wpdb->posts ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Safe atomic status rollback inside crash guard; clean_post_cache() follows.
		$wpdb->update(
			$wpdb->posts,
			array( 'post_status' => 'draft' ),
			array( 'ID' => $post_ID ),
			array( '%s' ),
			array( '%d' )
		);
		clean_post_cache( $post_ID );
	}
}


/**
 * Clear stored PHP error metadata for a code post.
 *
 * @param int $post_ID Custom code post ID.
 */
function codes_clear_php_error( $post_ID ) {
	$post_ID = absint( $post_ID );
	if ( $post_ID ) {
		delete_post_meta( $post_ID, '_codes_last_error' );
	}
}


/**
 * Track or retrieve the currently executing PHP code post ID via stack for shutdown recovery.
 *
 * @param int|null $set_post_id Pass positive ID to push onto stack, 0 to pop, or null to read top ID.
 * @return int
 */
function codes_active_php_execution_post( $set_post_id = null ) {
	static $stack = array();

	if ( null !== $set_post_id ) {
		$id = absint( $set_post_id );
		if ( $id > 0 ) {
			$stack[] = $id;
		} else {
			array_pop( $stack );
		}
	}

	return ! empty( $stack ) ? (int) end( $stack ) : 0;
}


/**
 * Register one-time PHP shutdown handler for fatal errors inside custom snippets.
 */
function codes_register_php_crash_handler() {
	static $registered = false;

	if ( ! $registered ) {
		$registered = true;
		register_shutdown_function( 'codes_php_crash_shutdown_handler' );
	}
}


/**
 * Auto-pause a crashing custom PHP snippet on fatal shutdown errors (including deferred hook callbacks).
 */
function codes_php_crash_shutdown_handler() {
	$last_error = error_get_last();
	if ( ! is_array( $last_error ) || ! isset( $last_error['type'] ) ) {
		return;
	}

	$fatal_types = E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR;
	if ( 0 === ( $last_error['type'] & $fatal_types ) ) {
		return;
	}

	$post_ID = codes_active_php_execution_post();

	// Also catch hook-callback fatals triggered inside `add_action()` / `add_filter()` after `require` finished.
	if ( ! $post_ID && ! empty( $last_error['file'] ) && defined( 'CODES_FOLDER_DIR' ) ) {
		$error_file = wp_normalize_path( (string) $last_error['file'] );
		$codes_dir  = rtrim( wp_normalize_path( CODES_FOLDER_DIR ), '/' ) . '/';

		if ( 0 === strpos( $error_file, $codes_dir )
			&& preg_match( '/^(\d+)-php-default(?:-bundle)?\.php$/', basename( $error_file ), $matches )
		) {
			$candidate_id = absint( $matches[1] );
			if ( $candidate_id && 'custom-code' === get_post_type( $candidate_id ) ) {
				$post_ID = $candidate_id;
			}
		}
	}

	if ( ! $post_ID ) {
		return;
	}

	$message = isset( $last_error['message'] ) ? $last_error['message'] : __( 'Fatal error while executing PHP code.', 'custom-codes' );
	$line    = isset( $last_error['line'] ) ? (int) $last_error['line'] : 0;

	codes_record_php_error( $post_ID, $message, $line, true );
	codes_active_php_execution_post( 0 );
}


/**
 * Execute a custom PHP file inside a Throwable + closure crash guard.
 *
 * @param string $file_directory Absolute path to the PHP file.
 * @param int    $code_post_id   Custom code post ID.
 * @param string $editor_name    Optional editor identifier for debug messages.
 * @param array  $codes_atts     Optional attributes passed from shortcode execution.
 */
function codes_execute_php_file( $file_directory, $code_post_id, $editor_name = '', $codes_atts = array() ) {
	if ( ! file_exists( $file_directory ) ) {
		return;
	}

	$codes_atts = is_array( $codes_atts ) ? $codes_atts : array();
	codes_register_php_crash_handler();
	codes_active_php_execution_post( $code_post_id );

	try {
		// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- $codes_atts is exposed inside required PHP snippet scope.
		$runner = static function ( $__codes_file, $codes_atts ) {
			require $__codes_file;
		};
		$runner( $file_directory, $codes_atts );
	} catch ( \Throwable $e ) {
		codes_record_php_error( $code_post_id, $e->getMessage(), (int) $e->getLine(), true );

		if ( defined( 'CODES_DEBUG' ) && CODES_DEBUG ) {
			wp_die(
				'CodeKit - Caught error on code #' . esc_html( $editor_name ? $editor_name : (string) $code_post_id ) . ': ' . esc_html( $e->getMessage() ) . "\n"
			);
		}
	} finally {
		codes_active_php_execution_post( 0 );
	}
}
