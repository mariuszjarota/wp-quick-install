<?php
/**
 * Plugin Name: WP Quick Install
 * Description: A dedicated drag-and-drop dashboard for installing plugin and theme ZIP files.
 * Version: 1.7.3
 * Author: Mariusz Jarota
 * Author URI: https://www.mariuszjarota.pl
 * Requires at least: 7.1.5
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
	const MAX_ARCHIVE_FILES = 10000;
	const MAX_ARCHIVE_FILE_SIZE = 67108864;

	public function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		add_action( 'admin_menu', array( $this, 'register_admin_pages' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_wp_quick_install_batch', array( $this, 'handle_batch_install' ) );
		add_action( 'wp_ajax_wp_quick_install_install', array( $this, 'ajax_install_archive' ) );
		add_action( 'wp_ajax_wp_quick_install_activate', array( $this, 'ajax_activate_plugins' ) );
		add_action( 'admin_notices', array( $this, 'render_batch_results' ) );
	}


	/**
	 * Load translations bundled with this plugin for the active WordPress locale.
	 *
	 * Register the plugin's custom language directory before admin hooks evaluate
	 * translated strings. This also lets WordPress reload the catalog on locale switches.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wp-quick-install', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}

	public function register_admin_pages() {
		add_submenu_page( 'plugins.php', __( 'Quick Install', 'wp-quick-install' ), __( 'Quick Install', 'wp-quick-install' ), 'upload_plugins', self::PLUGIN_PAGE_SLUG, array( $this, 'render_plugin_page' ) );
		add_submenu_page( 'themes.php', __( 'Quick Install', 'wp-quick-install' ), __( 'Quick Install', 'wp-quick-install' ), 'install_themes', self::THEME_PAGE_SLUG, array( $this, 'render_theme_page' ) );
	}

	public function render_plugin_page() { $this->render_upload_page( 'plugin' ); }
	public function render_theme_page() { $this->render_upload_page( 'theme' ); }

	private function render_upload_page( $type ) {
		$is_theme = 'theme' === $type;
		$capability = $is_theme ? 'install_themes' : 'upload_plugins';
		$permission_message = $is_theme ? __( 'You are not allowed to install themes on this site.', 'wp-quick-install' ) : __( 'You are not allowed to install plugins on this site.', 'wp-quick-install' );
		if ( ! current_user_can( $capability ) ) { wp_die( esc_html( $permission_message ) ); }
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
						<strong class="wp-quick-install-title"><?php esc_html_e( 'Drag and drop plugin or theme ZIP files here', 'wp-quick-install' ); ?></strong>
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

	private function inspect_archive( $archive_path ) {
		if ( ! class_exists( 'ZipArchive' ) || ! is_file( $archive_path ) || ! is_readable( $archive_path ) || filesize( $archive_path ) > self::MAX_ARCHIVE_FILE_SIZE ) {
			return new WP_Error( 'invalid_zip', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $archive_path, ZipArchive::CHECKCONS ) ) {
			return new WP_Error( 'invalid_zip', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}
		if ( 1 > $zip->numFiles || $zip->numFiles > self::MAX_ARCHIVE_FILES ) {
			$zip->close();
			return new WP_Error( 'archive_too_many_files', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}

		$roots         = array();
		$files         = array();
		$seen_paths    = array();
		$expanded_size = 0;
		$plugin_file   = '';
		$theme_file    = '';
		$max_size      = self::MAX_ARCHIVE_FILE_SIZE;
		$error         = null;

		for ( $index = 0; $index < $zip->numFiles; $index++ ) {
			$stat = $zip->statIndex( $index );
			if ( ! is_array( $stat ) || empty( $stat['name'] ) ) {
				$error = new WP_Error( 'invalid_zip_entry', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				break;
			}
			$name = (string) $stat['name'];
			if ( false !== strpos( $name, chr( 0 ) ) || false !== strpos( $name, '\\' ) || '/' === $name[0] || preg_match( '/^[A-Za-z]:/', $name ) || false !== strpos( $name, ':' ) ) {
				$error = new WP_Error( 'unsafe_archive_path', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				break;
			}
			$normalized = rtrim( $name, '/' );
			$segments   = explode( '/', $normalized );
			if ( '' === $normalized || in_array( '..', $segments, true ) || in_array( '.', $segments, true ) || in_array( '', $segments, true ) ) {
				$error = new WP_Error( 'unsafe_archive_path', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				break;
			}
			$path_key = strtolower( $normalized );
			if ( isset( $seen_paths[ $path_key ] ) ) {
				$error = new WP_Error( 'duplicate_archive_path', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				break;
			}
			$is_directory = '/' === substr( $name, -1 );
			if ( ! $is_directory ) {
				foreach ( $seen_paths as $existing_path => $existing_type ) {
					if ( 0 === strpos( $existing_path, $path_key . '/' ) || ( 'file' === $existing_type && 0 === strpos( $path_key, $existing_path . '/' ) ) ) {
						$error = new WP_Error( 'archive_path_conflict', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
						break 2;
					}
				}
			}
			$seen_paths[ $path_key ] = $is_directory ? 'directory' : 'file';
			$roots[ $segments[0] ]   = true;
			$size                    = isset( $stat['size'] ) ? absint( $stat['size'] ) : 0;
			$expanded_size          += $size;
			if ( $expanded_size > self::MAX_ARCHIVE_FILE_SIZE * 2 ) {
				$error = new WP_Error( 'archive_expanded_size', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				break;
			}

			$opsys      = 0;
			$attributes = 0;
			if ( $zip->getExternalAttributesIndex( $index, $opsys, $attributes ) && 3 === $opsys ) {
				$file_type = ( $attributes >> 16 ) & 0170000;
				if ( ! in_array( $file_type, array( 0, 0100000, 0040000 ), true ) ) {
					$error = new WP_Error( 'archive_special_file', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
					break;
				}
			}
			if ( $is_directory ) {
				continue;
			}
			$files[ $normalized ] = $index;
			if ( $size > $max_size ) {
				$error = new WP_Error( 'archive_header_too_large', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
				break;
			}
			if ( preg_match( '/\\.php$/i', $normalized ) ) {
				$content = $zip->getFromIndex( $index );
				if ( ! is_string( $content ) ) {
					$error = new WP_Error( 'archive_read_failed', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
					break;
				}
				try {
					token_get_all( $content, TOKEN_PARSE );
				} catch ( ParseError $parse_error ) {
					unset( $parse_error );
					$error = new WP_Error( 'archive_php_syntax', __( 'The ZIP archive contains a PHP file with invalid syntax.', 'wp-quick-install' ) );
					break;
				}
				if ( 1 === count( $segments ) - 1 && preg_match( '/^[\\s\\xEF\\xBB\\xBF]*<\\?php[\\s\\S]{0,12000}?Plugin Name\\s*:/mi', $content ) ) {
					$plugin_file = $normalized;
				}
			}
			if ( preg_match( '#^[^/]+/style\\.css$#i', $normalized ) ) {
				$content = $zip->getFromIndex( $index );
				if ( is_string( $content ) && preg_match( '/^[\\s\\xEF\\xBB\\xBF]*\\/\\*[\\s\\S]{0,12000}?Theme Name\\s*:/mi', $content ) ) {
					$theme_file = $normalized;
				}
			}
		}

		$zip->close();
		if ( is_wp_error( $error ) ) {
			return $error;
		}
		if ( 1 !== count( $roots ) ) {
			return new WP_Error( 'archive_root', __( 'The ZIP archive must contain exactly one top-level directory.', 'wp-quick-install' ) );
		}
		$root = (string) key( $roots );
		if ( ! preg_match( '/^[A-Za-z0-9._-]{1,120}$/', $root ) ) {
			return new WP_Error( 'archive_root_name', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}
		if ( $plugin_file && $theme_file ) {
			return new WP_Error( 'ambiguous_archive', __( 'Archive contains both a plugin and a theme. Use separate ZIP files.', 'wp-quick-install' ) );
		}
		if ( $plugin_file ) {
			$type = 'plugin';
		} elseif ( $theme_file ) {
			$type = 'theme';
		} else {
			return new WP_Error( 'unknown_archive', __( 'Unsupported archive: neither a plugin nor a theme was found.', 'wp-quick-install' ) );
		}

		/*
		 * When WP-Store is active, delegate the final archive policy check to
		 * its own validator. This keeps both plugins aligned as WP-Store's ZIP
		 * contract evolves instead of maintaining two subtly different policies.
		 */
		if ( class_exists( 'WP_Store_Zip' ) ) {
			$store_root = WP_Store_Zip::validate( $archive_path, $type, $root );
			if ( is_wp_error( $store_root ) ) {
				return $store_root;
			}
			if ( $root !== $store_root ) {
				return new WP_Error( 'wp_store_zip_root_mismatch', __( 'The ZIP package root is incompatible with WP-Store.', 'wp-quick-install' ) );
			}
		}
		return array(
			'root'        => $root,
			'type'        => $type,
			'plugin_file' => $plugin_file,
			'stylesheet'  => 'theme' === $type ? $root : '',
			'files'       => array_keys( $files ),
		);
	}

	private function detect_archive_type( $archive_path ) {
		$inspection = $this->inspect_archive( $archive_path );
		return is_wp_error( $inspection ) ? $inspection : $inspection['type'];
	}

	/**
	 * Find the WP-Store ownership mapping for a local package, when applicable.
	 *
	 * WP-Store owns GitHub provenance and update delivery. Quick Install must not
	 * invent a source for an arbitrary local ZIP, but it must preserve an existing
	 * WP-Store mapping when replacing that exact installed plugin or theme.
	 *
	 * @param string $archive_path Local ZIP path.
	 * @param string $type Detected resource type.
	 * @return array|null|WP_Error Existing WP-Store mapping, null when unmanaged, or validation error.
	 */
	private function get_wp_store_mapping( $archive_path, $type ) {
		if ( ! class_exists( 'WP_Store_Manifest' ) || ! class_exists( 'WP_Store_Zip' ) ) {
			return null;
		}

		$inspection = $this->inspect_archive( $archive_path );
		if ( is_wp_error( $inspection ) ) {
			return $inspection;
		}
		$root = $inspection['root'];
		if ( $type !== $inspection['type'] ) {
			return new WP_Error( 'wp_store_zip_type', __( 'The ZIP package type does not match the detected resource type.', 'wp-quick-install' ) );
		}

		$archive = new ZipArchive();
		if ( true !== $archive->open( $archive_path, ZipArchive::CHECKCONS ) ) {
			return new WP_Error( 'invalid_zip', __( 'Invalid ZIP archive.', 'wp-quick-install' ) );
		}

		$plugin_file = '';
		if ( 'plugin' === $type ) {
			for ( $index = 0; $index < $archive->numFiles; $index++ ) {
				$name = $archive->getNameIndex( $index );
				if ( ! is_string( $name ) || 0 !== strpos( $name, $root . '/' ) ) {
					continue;
				}
				$relative = substr( $name, strlen( $root ) + 1 );
				if ( false !== strpos( $relative, '/' ) || ! preg_match( '/\\.php$/i', $relative ) ) {
					continue;
				}
				$contents = $archive->getFromIndex( $index );
				if ( is_string( $contents ) && preg_match( '/^[\\s\\xEF\\xBB\\xBF]*<\\?php[\\s\\S]{0,12000}?Plugin Name:/mi', $contents ) ) {
					$plugin_file = $root . '/' . $relative;
					break;
				}
			}
		}
		$archive->close();

		foreach ( WP_Store_Manifest::all() as $mapping ) {
			if ( ! is_array( $mapping ) || $type !== ( $mapping['type'] ?? '' ) ) {
				continue;
			}
			if ( 'plugin' === $type && $root === ( $mapping['slug'] ?? '' ) ) {
				/*
				 * Keep the file path from the uploaded package. It may legitimately
				 * differ from the previous main file, while the WP-Store slug remains
				 * the same. The source ownership itself remains unchanged.
				 */
				$mapping['plugin_file'] = $plugin_file;
				return $mapping;
			}
			if ( 'theme' === $type && ! empty( $mapping['stylesheet'] ) && $root === $mapping['stylesheet'] && $root === ( $mapping['slug'] ?? '' ) ) {
				return $mapping;
			}
		}

		return null;
	}

	/**
	 * Refresh WP-Store's version metadata after replacing a mapped local package.
	 *
	 * @param array $mapping Existing source ownership mapping.
	 * @return void
	 */
	private function sync_wp_store_mapping( $mapping ) {
		if ( ! is_array( $mapping ) || ! class_exists( 'WP_Store_Manifest' ) ) {
			return;
		}

		/*
		 * WP-Store's upgrader_process_complete callback may have refreshed the
		 * mapping (including the plugin entry file) during Plugin_Upgrader::install().
		 * Start from that current record so Quick Install never writes stale
		 * ownership metadata back over WP-Store's result.
		 */
		$key     = sanitize_key( $mapping['type'] ) . ':' . sanitize_title( $mapping['slug'] );
		$records = WP_Store_Manifest::all();
		if ( isset( $records[ $key ] ) && is_array( $records[ $key ] ) ) {
			$mapping = $records[ $key ];
		}

		if ( 'plugin' === $mapping['type'] ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
			$plugins = get_plugins();
			if ( ! empty( $mapping['plugin_file'] ) && isset( $plugins[ $mapping['plugin_file'] ] ) ) {
				$mapping['version'] = isset( $plugins[ $mapping['plugin_file'] ]['Version'] ) ? $plugins[ $mapping['plugin_file'] ]['Version'] : $mapping['version'];
			}
		} elseif ( 'theme' === $mapping['type'] ) {
			$theme = wp_get_theme( $mapping['stylesheet'] );
			if ( $theme->exists() ) {
				$mapping['version'] = $theme->get( 'Version' );
			}
		}

		$mapping['updated_at'] = time();
		WP_Store_Manifest::put( $mapping );
	}
	/**
	 * Install or replace one already-validated local ZIP without leaving Quick Install.
	 *
	 * @param string $archive_path Uploaded temporary ZIP path.
	 * @param string $name Original archive filename.
	 * @return array Result data for the admin notice.
	 */
	public function install_archive( $archive_path, $name ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-theme-upgrader.php';

		$inspection = $this->inspect_archive( $archive_path );
		if ( is_wp_error( $inspection ) ) {
			return array( 'name' => $name, 'message' => $inspection->get_error_message(), 'success' => false );
		}
		$type = $inspection['type'];

		$capability = 'plugin' === $type ? 'upload_plugins' : 'install_themes';
		if ( ! current_user_can( $capability ) ) {
			return array( 'name' => $name, 'type' => $type, 'message' => __( 'You do not have permission to install this archive type.', 'wp-quick-install' ), 'success' => false );
		}

		$wp_store_mapping = $this->get_wp_store_mapping( $archive_path, $type );
		if ( is_wp_error( $wp_store_mapping ) ) {
			return array( 'name' => $name, 'type' => $type, 'message' => $wp_store_mapping->get_error_message(), 'success' => false );
		}

		/*
		 * Do not set WP-Store's global wps_pending transient here. WP-Store uses it
		 * for catalog installs and handles its own completion hook. This local ZIP
		 * flow keeps the existing source mapping in memory and updates that exact
		 * manifest record after the native upgrader returns. The matching ZIP root
		 * is already validated against the stored slug, so no extraction rename is
		 * needed.
		 */

		$upgrader_class = 'plugin' === $type ? 'Plugin_Upgrader' : 'Theme_Upgrader';
		$skin           = new Automatic_Upgrader_Skin();
		$upgrader       = new $upgrader_class( $skin );
		ob_start();
		$installed = $upgrader->install(
			$archive_path,
			array(
				'overwrite_package'           => true,
				'clear_destination'           => false,
				'abort_if_destination_exists' => false,
			)
		);
		$upgrader_output = ob_get_clean();
		unset( $upgrader_output );

		if ( file_exists( $archive_path ) ) {
			wp_delete_file( $archive_path );
		}



		$success = ! is_wp_error( $installed ) && true === $installed;
		$message = is_wp_error( $installed )
			? $installed->get_error_message()
			: ( $success ? __( 'Installation completed.', 'wp-quick-install' ) : __( 'Installation failed.', 'wp-quick-install' ) );

		if ( $success && is_array( $wp_store_mapping ) ) {
			$this->sync_wp_store_mapping( $wp_store_mapping );
		}

		$result = array( 'name' => $name, 'type' => $type, 'message' => $message, 'success' => $success );
		if ( $success && 'plugin' === $type && ! empty( $inspection['plugin_file'] ) ) {
			wp_clean_plugins_cache( true );
			$installed_plugins = get_plugins();
			$plugin_file       = $inspection['plugin_file'];
			if ( isset( $installed_plugins[ $plugin_file ] ) ) {
				$plugin_data             = $installed_plugins[ $plugin_file ];
				$result['plugin_file']   = $plugin_file;
				$result['plugin_name']   = ! empty( $plugin_data['Name'] ) ? $plugin_data['Name'] : $plugin_file;
			}
		}

		return $result;
	}


	/**
	 * Install one archive during the asynchronous, per-file installation flow.
	 *
	 * @return void
	 */
	public function ajax_install_archive() {
		check_ajax_referer( 'wp_quick_install_ajax', 'nonce' );
		if ( ! current_user_can( 'upload_plugins' ) && ! current_user_can( 'install_themes' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to install plugins or themes on this site.', 'wp-quick-install' ) ), 403 );
		}
		if ( ! isset( $_FILES['archive'] ) || ! is_array( $_FILES['archive'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a valid .zip file.', 'wp-quick-install' ) ), 400 );
		}

		$upload = $_FILES['archive'];
		if ( ! isset( $upload['name'], $upload['tmp_name'], $upload['error'] ) || ! is_string( $upload['name'] ) || ! is_string( $upload['tmp_name'] ) || ! is_numeric( $upload['error'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid ZIP archive.', 'wp-quick-install' ) ), 400 );
		}
		$name  = sanitize_file_name( wp_unslash( $upload['name'] ) );
		$tmp   = wp_normalize_path( $upload['tmp_name'] );
		$error = (int) $upload['error'];
		if ( UPLOAD_ERR_OK !== $error || ! $tmp || ! is_uploaded_file( $tmp ) || ! preg_match( '/\.zip$/i', $name ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid ZIP archive.', 'wp-quick-install' ) ), 400 );
		}

		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$result  = $this->install_archive( $tmp, $name );
		$plugins = array();
		if ( ! empty( $result['success'] ) && 'plugin' === ( $result['type'] ?? '' ) && ! empty( $result['plugin_file'] ) && isset( $result['plugin_name'] ) ) {
			$plugins[] = array(
				'file' => $result['plugin_file'],
				'name' => $result['plugin_name'],
			);
		}

		wp_send_json_success(
			array(
				'result'  => $result,
				'plugins' => $plugins,
			)
		);
	}

	/**
	 * Activate only explicitly selected, currently installed plugins.
	 *
	 * @return void
	 */
	/**
	 * Activate explicitly selected plugins and return an outcome for each unique entry.
	 *
	 * This method is separated from the AJAX transport so the activation rules can be
	 * exercised in the WordPress integration environment without terminating the request.
	 *
	 * @param array $requested Plugin file paths submitted by the current user.
	 * @return array
	 */
	public function activate_selected_plugins( $requested ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$installed = get_plugins();
		$results   = array();
		$seen      = array();

		foreach ( $requested as $plugin_file ) {
			if ( ! is_string( $plugin_file ) || '' === $plugin_file || validate_file( $plugin_file ) || ! isset( $installed[ $plugin_file ] ) ) {
				$results[] = array(
					'file'    => is_string( $plugin_file ) ? $plugin_file : '',
					'success' => false,
					'message' => __( 'The selected plugin is no longer available.', 'wp-quick-install' ),
				);
				continue;
			}
			if ( isset( $seen[ $plugin_file ] ) ) {
				continue;
			}
			$seen[ $plugin_file ] = true;

			if ( is_plugin_active( $plugin_file ) ) {
				$results[] = array( 'file' => $plugin_file, 'success' => true, 'message' => __( 'Plugin is already active.', 'wp-quick-install' ) );
				continue;
			}

			$activation = activate_plugin( $plugin_file, '', false, false );
			$results[]  = array(
				'file'    => $plugin_file,
				'success' => ! is_wp_error( $activation ),
				'message' => is_wp_error( $activation ) ? $activation->get_error_message() : __( 'Plugin activated successfully.', 'wp-quick-install' ),
			);
		}

		return $results;
	}

	/**
	 * Handle the nonce- and capability-protected plugin activation request.
	 *
	 * @return void
	 */
	public function ajax_activate_plugins() {
		check_ajax_referer( 'wp_quick_install_ajax', 'nonce' );
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to activate plugins on this site.', 'wp-quick-install' ) ), 403 );
		}

		$requested = isset( $_POST['plugins'] ) ? wp_unslash( $_POST['plugins'] ) : array();
		if ( ! is_array( $requested ) ) {
			wp_send_json_error( array( 'message' => __( 'The selected plugin list is invalid.', 'wp-quick-install' ) ), 400 );
		}

		wp_send_json_success( array( 'results' => $this->activate_selected_plugins( $requested ) ) );
	}


	public function handle_batch_install() {
		if ( ! current_user_can( 'upload_plugins' ) && ! current_user_can( 'install_themes' ) ) { wp_die( esc_html__( 'You are not allowed to install plugins on this site.', 'wp-quick-install' ) ); }
		if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'wp_quick_install_batch' ) ) {
			wp_die( esc_html__( 'Security check failed.', 'wp-quick-install' ) );
		}
		$archives = isset( $_FILES['archives'] ) && is_array( $_FILES['archives'] ) ? $_FILES['archives'] : array();
		if ( empty( $archives['name'] ) || ! is_array( $archives['name'] ) ) { wp_die( esc_html__( 'Please choose a valid .zip file.', 'wp-quick-install' ) ); }
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/theme.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-plugin-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/class-theme-upgrader.php';
		$results = array();
		foreach ( $archives['name'] as $index => $original_name ) {
			$name = sanitize_file_name( wp_unslash( $original_name ) );
			$error = isset( $archives['error'][ $index ] ) ? (int) $archives['error'][ $index ] : UPLOAD_ERR_NO_FILE;
			// PHP supplies tmp_name; normalize it and verify it is an actual HTTP upload before use.
			$tmp = isset( $archives['tmp_name'][ $index ] ) ? wp_normalize_path( $archives['tmp_name'][ $index ] ) : '';
			if ( UPLOAD_ERR_NO_FILE === $error ) { continue; }
			if ( UPLOAD_ERR_OK !== $error || ! $tmp || ! is_uploaded_file( $tmp ) || ! preg_match( '/\.zip$/i', $name ) ) {
				$results[] = array( 'name' => $name, 'message' => __( 'Invalid ZIP archive.', 'wp-quick-install' ), 'success' => false ); continue;
			}
			$results[] = $this->install_archive( $tmp, $name );
		}
		$redirect = wp_get_referer();
		if ( ! $redirect || false === strpos( $redirect, admin_url() ) ) { $redirect = admin_url( 'plugins.php?page=' . self::PLUGIN_PAGE_SLUG ); }
		set_transient( 'wp_quick_install_results_' . get_current_user_id(), $results, MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'wp-quick-install-results', '1', $redirect ) );
		exit;
	}

	public function render_batch_results() {
		if ( ! isset( $_GET['wp-quick-install-results'] ) || '1' !== sanitize_text_field( wp_unslash( $_GET['wp-quick-install-results'] ) ) ) { return; }
		$key = 'wp_quick_install_results_' . get_current_user_id();
		$results = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $results ) ) { return; }
		$successes = 0;
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Installation results', 'wp-quick-install' ) . '</strong></p><ul>';
		foreach ( $results as $result ) {
			$success = ! empty( $result['success'] );
			if ( $success ) { $successes++; }
			$type_label = isset( $result['type'] ) ? ( 'plugin' === $result['type'] ? __( 'Plugin', 'wp-quick-install' ) : __( 'Theme', 'wp-quick-install' ) ) : 'ZIP';
			echo '<li><strong>' . esc_html( $result['name'] ) . '</strong> — ' . esc_html( $result['message'] ) . ' <span>(' . esc_html( $type_label ) . ')</span></li>';
		}
		// translators: 1: number of successful installations, 2: total number of uploaded archives.
		echo '</ul><p>' . esc_html( sprintf( __( 'Installed successfully: %1$d of %2$d.', 'wp-quick-install' ), $successes, count( $results ) ) ) . '</p></div>';
	}

	public function enqueue_assets( $hook_suffix ) {
		$hooks = array( 'plugins_page_' . self::PLUGIN_PAGE_SLUG, 'appearance_page_' . self::THEME_PAGE_SLUG );
		if ( ! in_array( $hook_suffix, $hooks, true ) ) { return; }
		$capability = 'appearance_page_' . self::THEME_PAGE_SLUG === $hook_suffix ? 'install_themes' : 'upload_plugins';
		if ( ! current_user_can( $capability ) ) { return; }
		$plugin_data = get_file_data( __FILE__, array( 'Version' => 'Version' ) );
		$version = ! empty( $plugin_data['Version'] ) ? $plugin_data['Version'] : '1.6.3';
		wp_enqueue_style( 'wp-quick-install', plugin_dir_url( __FILE__ ) . 'assets/quick-install.css', array(), $version );
		wp_enqueue_script( 'wp-quick-install', plugin_dir_url( __FILE__ ) . 'assets/quick-install.js', array(), $version, true );
		wp_localize_script( 'wp-quick-install', 'WPQuickInstall', array(
			'selected' => __( 'Selected file:', 'wp-quick-install' ), 'invalid' => __( 'Please choose a valid .zip file.', 'wp-quick-install' ),
			'installPlugin' => __( 'Install plugin', 'wp-quick-install' ), 'installTheme' => __( 'Install theme', 'wp-quick-install' ),
			'choose' => __( 'Choose a ZIP file', 'wp-quick-install' ), 'installMany' => __( 'Install selected files', 'wp-quick-install' ),
			'selectedMany' => __( 'ZIP archives selected:', 'wp-quick-install' ),
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'wp_quick_install_ajax' ),
			'installTitle' => __( 'Installing files', 'wp-quick-install' ),
			'installComplete' => __( 'Installation complete', 'wp-quick-install' ),
			'installing' => __( 'Installing', 'wp-quick-install' ),
			'installSuccess' => __( 'Installed successfully', 'wp-quick-install' ),
			'installFailure' => __( 'Installation failed', 'wp-quick-install' ),
			'activationTitle' => __( 'Choose plugins to activate', 'wp-quick-install' ),
			'activateAll' => __( 'Activate all plugins', 'wp-quick-install' ),
			'activateSelected' => __( 'Activate selected', 'wp-quick-install' ),
			'finish' => __( 'Finish', 'wp-quick-install' ),
			'working' => __( 'Please wait…', 'wp-quick-install' ),
			'noPlugins' => __( 'Installation is complete. There are no newly installed plugins to activate.', 'wp-quick-install' ),
			'activationFailure' => __( 'Some plugins could not be activated. Review the results below.', 'wp-quick-install' ),
			'close' => __( 'Close', 'wp-quick-install' ),
			'canActivate' => current_user_can( 'activate_plugins' ),
			'activationUnavailable' => __( 'Installation is complete, but your account cannot activate plugins.', 'wp-quick-install' ),
		) );
	}
}

new WP_Quick_Install();
