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
	 * Install one uploaded archive and return its result without redirecting.
	 *
	 * @return void
	 */
	public function install_archive() {
		check_ajax_referer( 'wp_quick_install_ajax', 'nonce' );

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
		$name   = isset( $upload['name'] ) ? sanitize_file_name( wp_unslash( $upload['name'] ) ) : '';
		$error  = isset( $upload['error'] ) ? (int) $upload['error'] : UPLOAD_ERR_NO_FILE;
		$tmp    = isset( $upload['tmp_name'] ) ? wp_normalize_path( $upload['tmp_name'] ) : '';

		if (
			UPLOAD_ERR_OK !== $error ||
			! $tmp ||
			! is_uploaded_file( $tmp ) ||
			! preg_match( '/\.zip$/i', $name )
		) {
			wp_send_json_success(
				array(
					'result' => array(
						'name'    => $name,
						'message' => __( 'Invalid ZIP archive.', 'wp-quick-install' ),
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

		$requested = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', array_filter( $requested, 'is_string' ) ) ) ) );
		if ( empty( $requested ) || count( $requested ) > 100 ) {
			wp_send_json_error(
				array( 'message' => __( 'Select at least one installed plugin to activate.', 'wp-quick-install' ) ),
				400
			);
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		wp_clean_plugins_cache( true );
		$installed = get_plugins();
		$results   = array();

		foreach ( $requested as $plugin_file ) {
			if ( ! isset( $installed[ $plugin_file ] ) || is_plugin_active( $plugin_file ) || ( is_multisite() && is_plugin_active_for_network( $plugin_file ) ) ) {
				$results[] = array(
					'plugin_file' => $plugin_file,
					'success'     => isset( $installed[ $plugin_file ] ),
					'message'     => isset( $installed[ $plugin_file ] )
						? __( 'Plugin is already active.', 'wp-quick-install' )
						: __( 'The selected plugin is no longer installed.', 'wp-quick-install' ),
				);
				continue;
			}

			$activation = activate_plugin( $plugin_file, '', false, true );
			$results[]   = array(
				'plugin_file' => $plugin_file,
				'success'     => ! is_wp_error( $activation ),
				'message'     => is_wp_error( $activation )
					? $activation->get_error_message()
					: __( 'Plugin activated successfully.', 'wp-quick-install' ),
			);
		}

		wp_send_json_success( array( 'results' => $results ) );
	}
}
