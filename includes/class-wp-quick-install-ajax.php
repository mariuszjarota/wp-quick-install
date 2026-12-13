<?php
/**
 * AJAX endpoints for the WP Quick Install installation and activation flow.
 *
 * @package WP_Quick_Install
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WP_Quick_Install_Ajax {
	/**
	 * Native installer instance.
	 *
	 * @var WP_Quick_Install
	 */
	private $installer;

	/**
	 * Register authenticated admin AJAX actions.
	 *
	 * @param WP_Quick_Install $installer Native ZIP installer.
	 */
	public function __construct( $installer ) {
		$this->installer = $installer;
		add_action( 'wp_ajax_wp_quick_install_install', array( $this, 'install_archive' ) );
		add_action( 'wp_ajax_wp_quick_install_activate', array( $this, 'activate_plugins' ) );
	}

	/**
	 * Verify the AJAX nonce without passing malformed non-string input to core.
	 *
	 * @return void
	 */
	private function verify_nonce() {
		$nonce = isset( $_REQUEST['nonce'] ) && is_string( $_REQUEST['nonce'] )
			? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) )
			: '';

		if ( ! wp_verify_nonce( $nonce, 'wp_quick_install_ajax' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Security check failed.', 'wp-quick-install' ) ),
				403
			);
		}
	}

	/**
	 * Install one uploaded archive and return its result without redirecting.
	 *
	 * @return void
	 */
	public function install_archive() {
		$this->verify_nonce();

		if ( ! current_user_can( 'upload_plugins' ) && ! current_user_can( 'install_themes' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to install plugins or themes on this site.', 'wp-quick-install' ) ),
				403
			);
		}

		if ( ! isset( $_FILES['archive'] ) || ! is_array( $_FILES['archive'] ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Please choose a valid .zip file.', 'wp-quick-install' ) ),
				400
			);
		}

		$upload = $_FILES['archive'];
		$name   = isset( $upload['name'] ) && is_string( $upload['name'] )
			? sanitize_file_name( wp_unslash( $upload['name'] ) )
			: '';
		$error  = isset( $upload['error'] ) && is_numeric( $upload['error'] )
			? (int) $upload['error']
			: UPLOAD_ERR_NO_FILE;
		$tmp    = isset( $upload['tmp_name'] ) && is_string( $upload['tmp_name'] )
			? wp_normalize_path( wp_unslash( $upload['tmp_name'] ) )
			: '';

		$upload_message = '';
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			$upload_message = __( 'The uploaded file exceeds the server upload size limit.', 'wp-quick-install' );
		} elseif ( UPLOAD_ERR_PARTIAL === $error ) {
			$upload_message = __( 'The file was only partially uploaded. Please try again.', 'wp-quick-install' );
		} elseif ( UPLOAD_ERR_NO_FILE === $error ) {
			$upload_message = __( 'Please choose a valid .zip file.', 'wp-quick-install' );
		} elseif ( UPLOAD_ERR_OK !== $error ) {
			$upload_message = __( 'The uploaded file could not be received. Please try again.', 'wp-quick-install' );
		} elseif ( ! $tmp || ! is_uploaded_file( $tmp ) ) {
			$upload_message = __( 'The uploaded file could not be verified. Please try again.', 'wp-quick-install' );
		} elseif ( ! preg_match( '/\.zip$/i', $name ) ) {
			$upload_message = __( 'Only .zip archives are supported.', 'wp-quick-install' );
		}

		if ( $upload_message ) {
			wp_send_json_success(
				array(
					'result' => array(
						'name'    => $name,
						'message' => $upload_message,
						'success' => false,
					),
				)
			);
		}

		$result = $this->installer->install_archive( $tmp, $name );

		wp_send_json_success( array( 'result' => $result ) );
	}

	/**
	 * Activate only explicitly selected, currently installed plugins.
	 *
	 * @return void
	 */
	public function activate_plugins() {
		check_ajax_referer( 'wp_quick_install_ajax', 'nonce' );

		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You are not allowed to activate plugins on this site.', 'wp-quick-install' ) ),
				403
			);
		}

		$requested = isset( $_POST['plugin_files'] ) && is_array( $_POST['plugin_files'] )
			? wp_unslash( $_POST['plugin_files'] )
			: array();
		$results   = $this->activate_selected_plugins( $requested );

		if ( is_wp_error( $results ) ) {
			wp_send_json_error( array( 'message' => $results->get_error_message() ), 400 );
		}

		wp_send_json_success( array( 'results' => $results ) );
	}

	/**
	 * Validate and activate an explicit list of installed plugin files.
	 *
	 * Kept separate from the JSON endpoint so the activation rules can be
	 * exercised directly by the WordPress integration suite.
	 *
	 * @param array $requested Requested plugin file paths.
	 * @return array|WP_Error Per-plugin results or a validation error.
	 */
	public function activate_selected_plugins( $requested ) {
		if ( ! is_array( $requested ) ) {
			return new WP_Error(
				'invalid_plugin_selection',
				__( 'Select at least one installed plugin to activate.', 'wp-quick-install' )
			);
		}

		$requested = array_filter( $requested, 'is_string' );
		$requested = array_map( 'sanitize_text_field', $requested );
		$requested = array_values( array_unique( array_filter( $requested ) ) );
		if ( empty( $requested ) || count( $requested ) > 100 ) {
			return new WP_Error( 'invalid_plugin_selection', __( 'Select at least one installed plugin to activate.', 'wp-quick-install' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		wp_clean_plugins_cache( true );
		$installed = get_plugins();
		$results   = array();

		foreach ( $requested as $plugin_file ) {
			if ( ! isset( $installed[ $plugin_file ] ) ) {
				$results[] = array(
					'plugin_file' => $plugin_file,
					'success'     => false,
					'message'     => __( 'The selected plugin is no longer installed.', 'wp-quick-install' ),
				);
				continue;
			}

			if ( is_plugin_active( $plugin_file ) || ( is_multisite() && is_plugin_active_for_network( $plugin_file ) ) ) {
				$results[] = array(
					'plugin_file' => $plugin_file,
					'success'     => true,
					'message'     => __( 'Plugin is already active.', 'wp-quick-install' ),
				);
				continue;
			}

			$activation = activate_plugin( $plugin_file, '', false, false );
			$results[]   = array(
				'plugin_file' => $plugin_file,
				'success'     => ! is_wp_error( $activation ),
				'message'     => is_wp_error( $activation )
					? $activation->get_error_message()
					: __( 'Plugin activated successfully.', 'wp-quick-install' ),
			);
		}

		return $results;
	}
}
