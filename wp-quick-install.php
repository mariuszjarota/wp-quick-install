<?php
/**
 * Plugin Name: WP Quick Install
 * Description: A dedicated drag-and-drop dashboard for installing plugin and theme ZIP files.
 * Version: 1.4.1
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
		if ( 'wp-quick-install' !== $domain || 0 !== strpos( determine_locale(), 'pl_' ) && 'pl' !== determine_locale() ) {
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

		$description = __( 'You can select multiple plugin and theme archives. Each archive will be detected and installed as the correct type.', 'wp-quick-install' );
		?>
		<div class="wrap wp-quick-install-page">
			<h1><?php esc_html_e( 'Quick Install', 'wp-quick-install' ); ?></h1>
			<p class="wp-quick-install-intro"><?php echo esc_html( $description ); ?></p>

			<div class="wp-quick-install-panel">
				<form class="wp-quick-install-form" data-quick-install-type="<?php echo esc_attr( $type ); ?>" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="wp_quick_install_batch" />
					<?php wp_nonce_field( 'wp_quick_install_batch' ); ?>
					<label class="wp-quick-install-dropzone" for="quick-install-files" tabindex="0">
						<span class="wp-quick-install-icon" aria-hidden="true">↑</span>
						<strong class="wp-quick-install-title"><?php esc_html_e( 'Drag and drop your plugin ZIP here', 'wp-quick-install' ); ?></strong>
						<span class="wp-quick-install-hint"><?php esc_html_e( 'or click to browse files on your computer', 'wp-quick-install' ); ?></span>
						<span class="wp-quick-install-filename" aria-live="polite"></span>
					</label>
					<input type="file" id="quick-install-files" name="archives[]" accept=".zip,application/zip" multiple required />
					<button type="submit" class="button button-primary wp-quick-install-submit" disabled><?php esc_html_e( 'Choose a ZIP file', 'wp-quick-install' ); ?></button>
					<p class="wp-quick-install-note"><?php echo esc_html( $description ); ?></p>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Detect archive type by inspecting its contents, not by the screen it was uploaded from.
	 */
	private function detect_archive_type( $archive_path ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			return new WP_Error( 'zip_unavailable', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $archive_path ) ) {
			return new WP_Error( 'invalid_zip', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}

		$plugin_found = false;
		$theme_found  = false;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$name = $zip->getNameIndex( $i );
			if ( ! is_string( $name ) || false !== strpos( $name, '../' ) || 0 === strpos( $name, '/' ) ) {
				continue;
			}
			if ( preg_match( '#^[^/]+/[^/]+\.php$#', $name ) && false !== stripos( $name, '.php' ) ) {
				$content = $zip->getFromIndex( $i );
				if ( is_string( $content ) && preg_match( '/^[\s\xEF\xBB\xBF]*<\?php[\s\S]{0,12000}?(?:Plugin Name|Plugin URI|Description):/mi', $content ) ) {
					$plugin_found = true;
				}
			}
			if ( preg_match( '#^[^/]+/style\.css$#i', $name ) ) {
				$content = $zip->getFromIndex( $i );
				if ( is_string( $content ) && preg_match( '/^[\s\xEF\xBB\xBF]*\/\*[\s\S]{0,12000}?Theme Name\s*:/mi', $content ) ) {
					$theme_found = true;
				}
			}
		}
		$zip->close();

		if ( $plugin_found && ! $theme_found ) {
			return 'plugin';
		}
		if ( $theme_found && ! $plugin_found ) {
			return 'theme';
		}
		if ( $plugin_found && $theme_found ) {
			return new WP_Error( 'ambiguous_archive', __( 'Unsupported archive: neither a plugin nor a theme was found.', 'wp-quick-install' ) );
		}
		return new WP_Error( 'unknown_archive', __( 'Unsupported archive: neither a plugin nor a theme was found.', 'wp-quick-install' ) );
	}

	/**
	 * Install each uploaded archive with the matching native WordPress upgrader.
	 */
	public function handle_batch_install() {
		if ( ! current_user_can( 'upload_plugins' ) && ! current_user_can( 'install_themes' ) ) {
			wp_die( esc_html__( 'You are not allowed to install plugins on this site.', 'wp-quick-install' ) );
		}
		check_admin_referer( 'wp_quick_install_batch' );

		if ( empty( $_FILES['archives'] ) || empty( $_FILES['archives']['name'] ) || ! is_array( $_FILES['archives']['name'] ) ) {
			wp_die( esc_html__( 'Please choose a valid .zip file.', 'wp-quick-install' ) );
		}

		$archives = array();
		foreach ( $_FILES['archives']['name'] as $index => $name ) {
			$error = isset( $_FILES['archives']['error'][ $index ] ) ? (int) $_FILES['archives']['error'][ $index ] : UPLOAD_ERR_NO_FILE;
			if ( UPLOAD_ERR_NO_FILE === $error ) {
				continue;
			}
			if ( UPLOAD_ERR_OK !== $error || ! isset( $_FILES['archives']['tmp_name'][ $index ] ) ) {
				$archives[] = array( 'name' => sanitize_file_name( $name ), 'error' => __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				continue;
			}
			$tmp = $_FILES['archives']['tmp_name'][ $index ];
			if ( ! is_uploaded_file( $tmp ) || ! preg_match( '/\.zip$/i', $name ) ) {
				$archives[] = array( 'name' => sanitize_file_name( $name ), 'error' => __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				continue;
			}
			$type = $this->detect_archive_type( $tmp );
			if ( is_wp_error( $type ) ) {
				$archives[] = array( 'name' => sanitize_file_name( $name ), 'error' => $type->get_error_message() );
				continue;
			}
			if ( ( 'plugin' === $type && ! current_user_can( 'upload_plugins' ) ) || ( 'theme' === $type && ! current_user_can( 'install_themes' ) ) ) {
				$archives[] = array( 'name' => sanitize_file_name( $name ), 'error' => __( 'Batch installation requires permission to install both plugins and themes.', 'wp-quick-install' ) );
				continue;
			}
			$archives[] = array( 'name' => sanitize_file_name( $name ), 'tmp' => $tmp, 'type' => $type );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';

		$results = array();
		foreach ( $archives as $archive ) {
			if ( isset( $archive['error'] ) ) {
				$results[] = array( 'name' => $archive['name'], 'message' => $archive['error'], 'success' => false );
				continue;
			}
			$overrides = array( 'test_form' => false, 'test_type' => false, 'test_upload' => false );
			$upload = wp_handle_upload(
				array(
					'name'     => $archive['name'],
					'type'     => 'application/zip',
					'tmp_name' => $archive['tmp'],
					'error'    => 0,
					'size'     => isset( $_FILES['archives']['size'][ array_search( $archive['name'], $_FILES['archives']['name'], true ) ] ) ? (int) $_FILES['archives']['size'][ array_search( $archive['name'], $_FILES['archives']['name'], true ) ] : 0,
				),
				$overrides
			);
			if ( isset( $upload['error'] ) ) {
				$results[] = array( 'name' => $archive['name'], 'message' => $upload['error'], 'success' => false );
				continue;
			}

			$skin_class = 'plugin' === $archive['type'] ? 'Plugin_Installer_Skin' : 'Theme_Installer_Skin';
			$upgrader_class = 'plugin' === $archive['type'] ? 'Plugin_Upgrader' : 'Theme_Upgrader';
			$skin = new $skin_class( array( 'type' => 'upload', 'title' => ' ', 'skip_header_footer' => true ) );
			$skin->set_result( null );
			$upgrader = new $upgrader_class( $skin );
			$installed = $upgrader->install( $upload['file'] );
			@unlink( $upload['file'] );

			$results[] = array(
				'name'    => $archive['name'],
				'type'    => $archive['type'],
				'success' => ! is_wp_error( $installed ) && $installed,
				'message' => is_wp_error( $installed ) ? $installed->get_error_message() : ( $installed ? __( 'Installation completed.', 'wp-quick-install' ) : __( 'Installation failed.', 'wp-quick-install' ) ),
			);
		}

		$redirect = wp_get_referer();
		if ( ! $redirect ) {
			$redirect = admin_url( 'plugins.php?page=' . self::PLUGIN_PAGE_SLUG );
		}
		set_transient( 'wp_quick_install_results_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'wp-quick-install-results', '1', $redirect ) );
		exit;
	}

	public function render_batch_results() {
		if ( empty( $_GET['wp-quick-install-results'] ) ) {
			return;
		}
		$key = 'wp_quick_install_results_' . get_current_user_id();
		$results = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $results ) ) {
			return;
		}
		$successes = 0;
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Installation results', 'wp-quick-install' ) . '</strong></p><ul>';
		foreach ( $results as $result ) {
			$success = ! empty( $result['success'] );
			if ( $success ) {
				$successes++;
			}
			echo '<li><strong>' . esc_html( $result['name'] ) . '</strong> — ' . esc_html( $result['message'] ) . ' <span>(' . esc_html( isset( $result['type'] ) ? $result['type'] : 'ZIP' ) . ')</span></li>';
		}
		echo '</ul><p>' . esc_html( sprintf( __( 'Installed successfully: %1$d of %2$d.', 'wp-quick-install' ), $successes, count( $results ) ) ) . '</p></div>';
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
				'installMany'  => __( 'Install selected files', 'wp-quick-install' ),
				'selectedMany' => __( 'ZIP archives selected:', 'wp-quick-install' ),
			)
		);
	}
}

new WP_Quick_Install();
