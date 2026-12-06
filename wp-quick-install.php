<?php
/**
 * Plugin Name: WP Quick Install
 * Description: A dedicated drag-and-drop dashboard for installing plugin and theme ZIP files.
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
	const PLUGIN_PAGE_SLUG = 'wp-quick-install';
	const THEME_PAGE_SLUG  = 'wp-quick-install-theme';

	public function __construct() {
		add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_pages' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'gettext_wp-quick-install', array( $this, 'translate_polish_strings' ), 10, 3 );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'wp-quick-install', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	/**
	 * Provide Polish UI strings even when a language pack has not been installed separately.
	 */
	public function translate_polish_strings( $translation, $text, $domain ) {
		if ( 'wp-quick-install' !== $domain || ! str_starts_with( determine_locale(), 'pl_' ) && 'pl' !== determine_locale() ) {
			return $translation;
		}

		$strings = array(
			'Quick Install' => 'Szybka instalacja',
			'You are not allowed to install plugins on this site.' => 'Nie masz uprawnień do instalowania wtyczek w tej witrynie.',
			'You are not allowed to install themes on this site.' => 'Nie masz uprawnień do instalowania motywów w tej witrynie.',
			'Install a plugin from a ZIP file. Drop the archive below or choose it from your computer.' => 'Zainstaluj wtyczkę z pliku ZIP. Przeciągnij archiwum w wyznaczone miejsce lub wybierz je z komputera.',
			'Install a theme from a ZIP file. Drop the archive below or choose it from your computer.' => 'Zainstaluj motyw z pliku ZIP. Przeciągnij archiwum w wyznaczone miejsce lub wybierz je z komputera.',
			'Drag and drop your plugin ZIP here' => 'Przeciągnij tutaj plik ZIP wtyczki',
			'Drag and drop your theme ZIP here' => 'Przeciągnij tutaj plik ZIP motywu',
			'or click to browse files on your computer' => 'lub kliknij, aby wybrać plik z komputera',
			'Choose a ZIP file' => 'Wybierz plik ZIP',
			'ZIP files only. WordPress will handle the installation using its built-in plugin installer.' => 'Tylko pliki ZIP. Instalacją zajmie się wbudowany instalator wtyczek WordPressa.',
			'ZIP files only. WordPress will handle the installation using its built-in theme installer.' => 'Tylko pliki ZIP. Instalacją zajmie się wbudowany instalator motywów WordPressa.',
			'Selected file:' => 'Wybrany plik:',
			'Please choose a valid .zip file.' => 'Wybierz prawidłowy plik .zip.',
			'Install plugin' => 'Zainstaluj wtyczkę',
			'Install theme' => 'Zainstaluj motyw',
		);

		return isset( $strings[ $text ] ) ? $strings[ $text ] : $translation;
	}

	public function register_admin_pages() {
		add_submenu_page(
			'plugins.php',
			__( 'Quick Install', 'wp-quick-install' ),
			__( 'Quick Install', 'wp-quick-install' ),
			'upload_plugins',
			self::PLUGIN_PAGE_SLUG,
			array( $this, 'render_plugin_page' )
		);

		add_submenu_page(
			'themes.php',
			__( 'Quick Install', 'wp-quick-install' ),
			__( 'Quick Install', 'wp-quick-install' ),
			'install_themes',
			self::THEME_PAGE_SLUG,
			array( $this, 'render_theme_page' )
		);
	}

	public function render_plugin_page() {
		$this->render_upload_page( 'plugin' );
	}

	public function render_theme_page() {
		$this->render_upload_page( 'theme' );
	}

	private function render_upload_page( $type ) {
		$is_theme = 'theme' === $type;
		$capability = $is_theme ? 'install_themes' : 'upload_plugins';
		$permission_message = $is_theme
			? __( 'You are not allowed to install themes on this site.', 'wp-quick-install' )
			: __( 'You are not allowed to install plugins on this site.', 'wp-quick-install' );

		if ( ! current_user_can( $capability ) ) {
			wp_die( esc_html( $permission_message ) );
		}

		$description = $is_theme
			? __( 'Install a theme from a ZIP file. Drop the archive below or choose it from your computer.', 'wp-quick-install' )
			: __( 'Install a plugin from a ZIP file. Drop the archive below or choose it from your computer.', 'wp-quick-install' );
		$drop_label = $is_theme
			? __( 'Drag and drop your theme ZIP here', 'wp-quick-install' )
			: __( 'Drag and drop your plugin ZIP here', 'wp-quick-install' );
		$note = $is_theme
			? __( 'ZIP files only. WordPress will handle the installation using its built-in theme installer.', 'wp-quick-install' )
			: __( 'ZIP files only. WordPress will handle the installation using its built-in plugin installer.', 'wp-quick-install' );
		$action = $is_theme ? 'upload-theme' : 'upload-plugin';
		$nonce_action = $is_theme ? 'theme-upload' : 'plugin-upload';
		$field_name = $is_theme ? 'themezip' : 'pluginzip';
		$install_label = $is_theme ? __( 'Install theme', 'wp-quick-install' ) : __( 'Install plugin', 'wp-quick-install' );
		?>
		<div class="wrap wp-quick-install-page">
			<h1><?php esc_html_e( 'Quick Install', 'wp-quick-install' ); ?></h1>
			<p class="wp-quick-install-intro"><?php echo esc_html( $description ); ?></p>

			<div class="wp-quick-install-panel">
				<form class="wp-quick-install-form" data-quick-install-type="<?php echo esc_attr( $type ); ?>" method="post" enctype="multipart/form-data" action="<?php echo esc_url( self_admin_url( 'update.php?action=' . $action ) ); ?>">
					<?php wp_nonce_field( $nonce_action ); ?>
					<label class="wp-quick-install-dropzone" for="<?php echo esc_attr( $field_name ); ?>" tabindex="0">
						<span class="wp-quick-install-icon" aria-hidden="true">↑</span>
						<strong class="wp-quick-install-title"><?php echo esc_html( $drop_label ); ?></strong>
						<span class="wp-quick-install-hint"><?php esc_html_e( 'or click to browse files on your computer', 'wp-quick-install' ); ?></span>
						<span class="wp-quick-install-filename" aria-live="polite"></span>
					</label>
					<input type="file" id="<?php echo esc_attr( $field_name ); ?>" name="<?php echo esc_attr( $field_name ); ?>" accept=".zip,application/zip" />
					<button type="submit" class="button button-primary wp-quick-install-submit" disabled><?php esc_html_e( 'Choose a ZIP file', 'wp-quick-install' ); ?></button>
					<p class="wp-quick-install-note"><?php echo esc_html( $note ); ?></p>
				</form>
			</div>
		</div>
		<?php
	}

	public function enqueue_assets( $hook_suffix ) {
		$plugin_hook = 'plugins_page_' . self::PLUGIN_PAGE_SLUG;
		$theme_hook  = 'appearance_page_' . self::THEME_PAGE_SLUG;

		if ( ! in_array( $hook_suffix, array( $plugin_hook, $theme_hook ), true ) ) {
			return;
		}

		$is_theme = $theme_hook === $hook_suffix;
		$capability = $is_theme ? 'install_themes' : 'upload_plugins';
		if ( ! current_user_can( $capability ) ) {
			return;
		}

		$plugin_data = get_file_data( __FILE__, array( 'Version' => 'Version' ) );
		$version = ! empty( $plugin_data['Version'] ) ? $plugin_data['Version'] : '1.2.0';

		wp_enqueue_style( 'wp-quick-install', plugin_dir_url( __FILE__ ) . 'assets/quick-install.css', array(), $version );
		wp_enqueue_script( 'wp-quick-install', plugin_dir_url( __FILE__ ) . 'assets/quick-install.js', array(), $version, true );

		wp_localize_script(
			'wp-quick-install',
			'WPQuickInstall',
			array(
				'selected'     => __( 'Selected file:', 'wp-quick-install' ),
				'invalid'      => __( 'Please choose a valid .zip file.', 'wp-quick-install' ),
				'installPlugin'=> __( 'Install plugin', 'wp-quick-install' ),
				'installTheme' => __( 'Install theme', 'wp-quick-install' ),
				'choose'       => __( 'Choose a ZIP file', 'wp-quick-install' ),
			)
		);
	}
}

new WP_Quick_Install();
