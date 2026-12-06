<?php
/**
 * Plugin Name: WP Quick Install
 * Description: A faster ZIP upload experience on the WordPress Add Plugins screen, with drag and drop.
 * Version: 1.1.0
 * Author: Mariusz Jarota
 * Author URI: https://www.mariuszjarota.pl
 * Requires at least: 6.2
 * Tested up to: 7.1.5
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: wp-quick-install
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WP_Quick_Install {
	const VERSION = '1.0.0';

	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Load the small uploader UI only on Plugins > Add New.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'plugin-install.php' !== $hook_suffix || ! current_user_can( 'upload_plugins' ) ) {
			return;
		}

		wp_enqueue_style(
			'wp-quick-install',
			plugin_dir_url( __FILE__ ) . 'assets/quick-install.css',
			array(),
			self::VERSION
		);

		wp_enqueue_script(
			'wp-quick-install',
			plugin_dir_url( __FILE__ ) . 'assets/quick-install.js',
			array(),
			self::VERSION,
			true
		);

		wp_localize_script(
			'wp-quick-install',
			'WPQuickInstall',
			array(
				'selectPrompt' => __( 'Choose a ZIP file or drop it here', 'wp-quick-install' ),
				'selected'     => __( 'Selected file:', 'wp-quick-install' ),
				'invalid'      => __( 'Please choose a valid .zip file.', 'wp-quick-install' ),
				'install'      => __( 'Install plugin', 'wp-quick-install' ),
			)
		);
	}
}

new WP_Quick_Install();
