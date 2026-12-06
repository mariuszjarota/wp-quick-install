<?php
/**
 * Plugin Name: WP Quick Install
 * Description: A dedicated drag-and-drop dashboard for installing plugin ZIP files.
 * Version: 1.2.0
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
	const VERSION = '1.1.0';
	const PAGE_SLUG = 'wp-quick-install';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add a dedicated page under the Plugins menu.
	 */
	public function register_admin_page() {
		add_submenu_page(
			'plugins.php',
			__( 'Quick Install', 'wp-quick-install' ),
			__( 'Quick Install', 'wp-quick-install' ),
			'upload_plugins',
			self::PAGE_SLUG,
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Render the dedicated ZIP installation dashboard.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'upload_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to install plugins on this site.', 'wp-quick-install' ) );
		}
		?>
		<div class="wrap wp-quick-install-page">
			<h1><?php esc_html_e( 'Quick Install', 'wp-quick-install' ); ?></h1>
			<p class="wp-quick-install-intro"><?php esc_html_e( 'Install a plugin from a ZIP file. Drop the archive below or choose it from your computer.', 'wp-quick-install' ); ?></p>

			<div class="wp-quick-install-panel">
				<form class="wp-quick-install-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( self_admin_url( 'update.php?action=upload-plugin' ) ); ?>">
					<?php wp_nonce_field( 'plugin-upload' ); ?>
					<label class="wp-quick-install-dropzone" for="pluginzip" tabindex="0">
						<span class="wp-quick-install-icon" aria-hidden="true">↑</span>
						<strong class="wp-quick-install-title"><?php esc_html_e( 'Drag and drop your plugin ZIP here', 'wp-quick-install' ); ?></strong>
						<span class="wp-quick-install-hint"><?php esc_html_e( 'or click to browse files on your computer', 'wp-quick-install' ); ?></span>
						<span class="wp-quick-install-filename" aria-live="polite"></span>
					</label>
					<input type="file" id="pluginzip" name="pluginzip" accept=".zip,application/zip" />
					<button type="submit" class="button button-primary wp-quick-install-submit" disabled><?php esc_html_e( 'Choose a ZIP file', 'wp-quick-install' ); ?></button>
					<p class="wp-quick-install-note"><?php esc_html_e( 'ZIP files only. WordPress will handle the installation using its built-in plugin installer.', 'wp-quick-install' ); ?></p>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Load assets only on the dedicated Quick Install screen.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'plugins_page_' . self::PAGE_SLUG !== $hook_suffix || ! current_user_can( 'upload_plugins' ) ) {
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
				'selected' => __( 'Selected file:', 'wp-quick-install' ),
				'invalid'  => __( 'Please choose a valid .zip file.', 'wp-quick-install' ),
				'install'  => __( 'Install plugin', 'wp-quick-install' ),
				'choose'   => __( 'Choose a ZIP file', 'wp-quick-install' ),
			)
		);
	}
}

new WP_Quick_Install();
