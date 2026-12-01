<?php
/**
 * BD Cities for WooCommerce Plugin Updater
 *
 * Handles checking for and installing plugin updates directly from GitHub.
 *
 * @package BD_Cities_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class BD_Cities_Updater {

	/**
	 * Main plugin file full path.
	 *
	 * @var string
	 */
	private $plugin_file;

	/**
	 * Plugin basename (e.g. 'bd-cities-for-woocommerce/bd-cities-for-woocommerce.php').
	 *
	 * @var string
	 */
	private $plugin_slug;

	/**
	 * Plugin directory slug (e.g. 'bd-cities-for-woocommerce').
	 *
	 * @var string
	 */
	private $plugin_dir_slug;

	/**
	 * URL to remote update JSON manifest.
	 *
	 * @var string
	 */
	private $update_json_url;

	/**
	 * GitHub owner/repository identifier.
	 *
	 * @var string
	 */
	private $github_repo;

	/**
	 * Current installed plugin version.
	 *
	 * @var string
	 */
	private $current_version;

	/**
	 * Site transient cache key for remote update metadata.
	 *
	 * @var string
	 */
	private $cache_key = 'bd_cities_github_update_info_cache';

	/**
	 * Prevents duplicate remote fetches within the same PHP request.
	 *
	 * @var bool
	 */
	private $did_force_fetch = false;

	/**
	 * Constructor.
	 *
	 * @param string $plugin_file     Full path to main plugin file.
	 * @param string $update_json_url Remote URL to JSON file containing version metadata.
	 */
	public function __construct( $plugin_file, $update_json_url ) {
		$this->plugin_file     = $plugin_file;
		$this->plugin_slug     = plugin_basename( $this->plugin_file );
		$dir_slug              = dirname( $this->plugin_slug );
		$this->plugin_dir_slug = ( '.' !== $dir_slug && '' !== $dir_slug ) ? $dir_slug : basename( $this->plugin_slug, '.php' );
		$this->update_json_url = $update_json_url;
		$this->github_repo     = $this->resolve_github_repo();
		$this->current_version = $this->get_current_version();

		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'check_for_update' ) );
		add_filter( 'site_transient_update_plugins', array( $this, 'filter_update_plugins' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_api_details' ), 10, 3 );
		add_action( 'upgrader_process_complete', array( $this, 'purge_update_cache' ), 10, 2 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_directory' ), 10, 4 );
		add_action( 'admin_init', array( $this, 'maybe_force_update_check' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_row_meta' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'render_update_check_notice' ) );
	}

	/**
	 * Extract owner/repo from the configured GitHub URL.
	 *
	 * @return string
	 */
	private function resolve_github_repo() {
		if ( preg_match( '#^https?://(?:raw\.githubusercontent\.com|github\.com)/([^/]+/[^/]+)/#i', $this->update_json_url, $matches ) ) {
			return $matches[1];
		}

		return 'Royal-Technologies/BD-Cities-for-WooCommerce';
	}

	/**
	 * Get current plugin version.
	 *
	 * @return string
	 */
	private function get_current_version() {
		if ( defined( 'BD_CITIES_VERSION' ) && '' !== BD_CITIES_VERSION ) {
			return (string) BD_CITIES_VERSION;
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_data = get_plugin_data( $this->plugin_file );
		return ! empty( $plugin_data['Version'] ) ? (string) $plugin_data['Version'] : '26.12.01';
	}

	/**
	 * Build shared HTTP request arguments for GitHub calls.
	 *
	 * @param array $extra Optional overrides.
	 * @return array
	 */
	private function get_http_request_args( array $extra = array() ) {
		return array_merge(
			array(
				'timeout'    => 10,
				'sslverify'  => true,
				'user-agent' => 'WordPress-BDCities-Updater/' . $this->current_version,
			),
			$extra
		);
	}

	/**
	 * Default local plugin icons.
	 *
	 * @return array
	 */
	private function get_default_icons() {
		$assets_url = plugin_dir_url( $this->plugin_file ) . 'assets/images/';
		return array(
			'1x' => $assets_url . 'icon-128x128.png',
			'2x' => $assets_url . 'icon-256x256.png',
		);
	}

	/**
	 * Default local plugin banners.
	 *
	 * @return array
	 */
	private function get_default_banners() {
		$assets_url = plugin_dir_url( $this->plugin_file ) . 'assets/images/';
		return array(
			'low'  => $assets_url . 'banner-772x250.jpg',
			'high' => $assets_url . 'banner-1544x500.jpg',
		);
	}

	/**
	 * Merge remote icons or banners with local defaults.
	 *
	 * @param array $defaults Default asset URLs.
	 * @param mixed $remote   Remote asset object or array.
	 * @return array
	 */
	private function resolve_assets( array $defaults, $remote ) {
		if ( empty( $remote ) || ( ! is_array( $remote ) && ! is_object( $remote ) ) ) {
			return $defaults;
		}

		$merged = $defaults;
		foreach ( (array) $remote as $key => $url ) {
			if ( is_string( $url ) && '' !== $url ) {
				$merged[ $key ] = esc_url_raw( $url );
			}
		}

		return $merged;
	}

	/**
	 * Fetch update manifest JSON from GitHub raw URL.
	 *
	 * @param bool $force Bypass CDN caching when forcing a check.
	 * @return object|false
	 */
	private function fetch_manifest_data( $force = false ) {
		$update_url = $force ? add_query_arg( 'bd_cities_check', time(), $this->update_json_url ) : $this->update_json_url;
		$response   = wp_remote_get( $update_url, $this->get_http_request_args() );

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$raw_body    = wp_remote_retrieve_body( $response );
		$clean_body  = preg_replace( '/^\xEF\xBB\xBF/', '', trim( (string) $raw_body ) );
		$update_data = json_decode( $clean_body );

		if ( ! is_object( $update_data ) || empty( $update_data->version ) ) {
			return false;
		}

		return $update_data;
	}

	/**
	 * Inspect GitHub's /releases/latest redirect without consuming GitHub REST API quota.
	 *
	 * @return array|false Array with 'tag' and 'version' keys, or false on failure.
	 */
	private function fetch_latest_github_release() {
		$latest_url = sprintf( 'https://github.com/%s/releases/latest', $this->github_repo );
		$response   = wp_remote_head(
			$latest_url,
			$this->get_http_request_args( array( 'redirection' => 0 ) )
		);

		if ( is_wp_error( $response ) ) {
			return false;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );
		if ( $status_code < 300 || $status_code >= 400 ) {
			return false;
		}

		$location = wp_remote_retrieve_header( $response, 'location' );
		if ( is_array( $location ) ) {
			$location = reset( $location );
		}
		if ( ! is_string( $location ) || '' === $location ) {
			return false;
		}

		if ( preg_match( '#/releases/tag/(v?([0-9]+(?:\.[0-9]+)+))/?$#i', trim( $location ), $matches ) ) {
			return array(
				'tag'     => $matches[1],
				'version' => $matches[2],
			);
		}

		return false;
	}

	/**
	 * Resolve a verified download ZIP URL for a GitHub release tag.
	 *
	 * Prefers the release asset bd-cities-for-woocommerce.zip and falls back to GitHub tag archive.
	 *
	 * @param string $tag GitHub release tag name.
	 * @return string
	 */
	private function resolve_release_download_url( $tag ) {
		$asset_url = sprintf(
			'https://github.com/%s/releases/download/%s/bd-cities-for-woocommerce.zip',
			$this->github_repo,
			rawurlencode( $tag )
		);

		$head = wp_remote_head(
			$asset_url,
			$this->get_http_request_args( array( 'redirection' => 0 ) )
		);

		if ( ! is_wp_error( $head ) ) {
			$code = (int) wp_remote_retrieve_response_code( $head );
			if ( 200 === $code || ( $code >= 300 && $code < 400 ) ) {
				return $asset_url;
			}
		}

		return sprintf(
			'https://github.com/%s/archive/refs/tags/%s.zip',
			$this->github_repo,
			rawurlencode( $tag )
		);
	}

	/**
	 * Fetch and cache remote GitHub update metadata.
	 *
	 * @param bool $force Bypass cached transient.
	 * @return object|false
	 */
	private function get_remote_update_data( $force = false ) {
		$bypass_cache = $force && ! $this->did_force_fetch;

		if ( ! $bypass_cache ) {
			$cached = get_site_transient( $this->cache_key );
			if ( is_object( $cached ) && ! empty( $cached->version ) ) {
				return $cached;
			}
		}

		if ( $force ) {
			$this->did_force_fetch = true;
		}

		$manifest = $this->fetch_manifest_data( $bypass_cache );
		$release  = $this->fetch_latest_github_release();
		$homepage = sprintf( 'https://github.com/%s', $this->github_repo );

		if ( ! $manifest && ! $release ) {
			return false;
		}

		if ( ! $manifest ) {
			$update_data = (object) array(
				'version'      => $release['version'],
				'homepage'     => $homepage,
				'download_url' => $this->resolve_release_download_url( $release['tag'] ),
				'sections'     => (object) array(
					'changelog' => sprintf(
						'<p>%s</p>',
						esc_html(
							sprintf(
								/* translators: %s: GitHub release version number. */
								__( 'Release %s published on GitHub.', 'bd-cities-for-woocommerce' ),
								$release['version']
							)
						)
					),
				),
			);
		} else {
			$update_data = $manifest;

			if ( $release && version_compare( (string) $release['version'], (string) $update_data->version, '>' ) ) {
				$update_data->version      = $release['version'];
				$update_data->download_url = $this->resolve_release_download_url( $release['tag'] );
			} elseif ( empty( $update_data->download_url ) ) {
				$update_data->download_url = $release
					? $this->resolve_release_download_url( $release['tag'] )
					: sprintf( 'https://github.com/%s/releases/latest/download/bd-cities-for-woocommerce.zip', $this->github_repo );
			}
		}

		set_site_transient( $this->cache_key, $update_data, HOUR_IN_SECONDS );
		return $update_data;
	}

	/**
	 * Build a WordPress plugin update transient item.
	 *
	 * @param object $update_data Remote update metadata.
	 * @param string $version     Version string to record.
	 * @param string $package     ZIP download URL (empty when no update).
	 * @return object
	 */
	private function build_transient_item( $update_data, $version, $package ) {
		$homepage = ! empty( $update_data->homepage )
			? esc_url_raw( (string) $update_data->homepage )
			: sprintf( 'https://github.com/%s', $this->github_repo );

		return (object) array(
			'id'            => $this->plugin_slug,
			'slug'          => $this->plugin_dir_slug,
			'plugin'        => $this->plugin_slug,
			'new_version'   => (string) $version,
			'package'       => '' !== $package ? esc_url_raw( $package ) : '',
			'url'           => $homepage,
			'icons'         => $this->resolve_assets( $this->get_default_icons(), $update_data->icons ?? null ),
			'banners'       => $this->resolve_assets( $this->get_default_banners(), $update_data->banners ?? null ),
			'banners_rtl'   => array(),
			'tested'        => ! empty( $update_data->tested ) ? (string) $update_data->tested : '',
			'requires'      => ! empty( $update_data->requires ) ? (string) $update_data->requires : '',
			'requires_php'  => ! empty( $update_data->requires_php ) ? (string) $update_data->requires_php : '',
			'compatibility' => new stdClass(),
		);
	}

	/**
	 * Check for plugin updates from GitHub when WordPress updates its plugin transient.
	 *
	 * @param mixed $transient Update plugins transient object.
	 * @return mixed
	 */
	public function check_for_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$can_force   = function_exists( 'current_user_can' ) && current_user_can( 'update_plugins' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$force       = $can_force && ( ! empty( $_GET['force-check'] ) || ! empty( $_GET['bd_cities_check_update'] ) );
		$update_data = $this->get_remote_update_data( $force );

		if ( ! $update_data ) {
			return $transient;
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$current_version = $this->get_current_version();
		$remote_version  = (string) $update_data->version;

		if ( version_compare( $current_version, $remote_version, '<' ) ) {
			$download_url = ! empty( $update_data->download_url ) ? (string) $update_data->download_url : '';
			$transient->response[ $this->plugin_slug ] = $this->build_transient_item( $update_data, $remote_version, $download_url );
			unset( $transient->no_update[ $this->plugin_slug ] );
		} else {
			$transient->no_update[ $this->plugin_slug ] = $this->build_transient_item( $update_data, $current_version, '' );
			unset( $transient->response[ $this->plugin_slug ] );
		}

		return $transient;
	}

	/**
	 * Filter the transient to prevent stale updates and enable WordPress Auto-Updates toggle UI.
	 *
	 * @param mixed $transient Update plugins transient object.
	 * @return mixed
	 */
	public function filter_update_plugins( $transient ) {
		if ( ! is_object( $transient ) ) {
			$transient = new stdClass();
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			$transient->response = array();
		}
		if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
			$transient->no_update = array();
		}

		$current_version = $this->get_current_version();

		if ( ! empty( $transient->response[ $this->plugin_slug ] ) ) {
			$new_version = isset( $transient->response[ $this->plugin_slug ]->new_version )
				? (string) $transient->response[ $this->plugin_slug ]->new_version
				: '';

			if ( '' !== $new_version && version_compare( $current_version, $new_version, '>=' ) ) {
				unset( $transient->response[ $this->plugin_slug ] );
			}
		}

		if ( empty( $transient->response[ $this->plugin_slug ] ) && empty( $transient->no_update[ $this->plugin_slug ] ) ) {
			$transient->no_update[ $this->plugin_slug ] = (object) array(
				'id'            => $this->plugin_slug,
				'slug'          => $this->plugin_dir_slug,
				'plugin'        => $this->plugin_slug,
				'new_version'   => $current_version,
				'url'           => sprintf( 'https://github.com/%s', $this->github_repo ),
				'package'       => '',
				'icons'         => $this->get_default_icons(),
				'banners'       => $this->get_default_banners(),
				'banners_rtl'   => array(),
				'compatibility' => new stdClass(),
			);
		}

		return $transient;
	}

	/**
	 * Purge update transient caches after upgrade completes.
	 *
	 * @param WP_Upgrader $upgrader Upgrader instance.
	 * @param array       $options  Upgrade action metadata.
	 */
	public function purge_update_cache( $upgrader, $options ) {
		if ( isset( $options['action'], $options['type'] ) && 'update' === $options['action'] && 'plugin' === $options['type'] ) {
			if ( isset( $options['plugins'] ) && in_array( $this->plugin_slug, (array) $options['plugins'], true ) ) {
				delete_site_transient( $this->cache_key );
				delete_site_transient( 'update_plugins' );
			}
		}
	}

	/**
	 * Normalize extracted plugin folder name during upgrades from GitHub zips.
	 *
	 * @param string|WP_Error $source        Extracted source directory path.
	 * @param string          $remote_source Remote package path.
	 * @param WP_Upgrader     $upgrader      Upgrader instance.
	 * @param array           $hook_extra    Extra hook args.
	 * @return string|WP_Error
	 */
	public function fix_source_directory( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) ) {
			return $source;
		}

		$target_plugin = isset( $hook_extra['plugin'] ) ? (string) $hook_extra['plugin'] : '';
		if ( $target_plugin !== $this->plugin_slug ) {
			return $source;
		}

		$source_dir_name = untrailingslashit( basename( $source ) );
		if ( $source_dir_name === $this->plugin_dir_slug ) {
			return $source;
		}

		$new_source = trailingslashit( dirname( untrailingslashit( $source ) ) ) . $this->plugin_dir_slug;
		if ( $wp_filesystem && $wp_filesystem->move( $source, $new_source, true ) ) {
			return trailingslashit( $new_source );
		}

		return $source;
	}

	/**
	 * Return plugin details for the "View Details" popup modal.
	 *
	 * @param mixed  $result Existing plugin API result.
	 * @param string $action Requested API action.
	 * @param object $args   API request arguments.
	 * @return mixed
	 */
	public function plugin_api_details( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || $args->slug !== $this->plugin_dir_slug ) {
			return $result;
		}

		$update_data = $this->get_remote_update_data();
		if ( ! is_object( $update_data ) ) {
			return $result;
		}

		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugin_data = get_plugin_data( $this->plugin_file );
		$author_name = ! empty( $plugin_data['Author'] ) ? $plugin_data['Author'] : 'Royal Technologies';
		$author_uri  = ! empty( $plugin_data['AuthorURI'] ) ? $plugin_data['AuthorURI'] : 'https://www.royaltechbd.com';
		$homepage    = ! empty( $update_data->homepage )
			? (string) $update_data->homepage
			: sprintf( 'https://github.com/%s', $this->github_repo );

		return (object) array(
			'name'          => ! empty( $plugin_data['Name'] ) ? $plugin_data['Name'] : 'BD Cities for WooCommerce',
			'slug'          => $this->plugin_dir_slug,
			'version'       => (string) ( $update_data->version ?? $this->get_current_version() ),
			'author'        => sprintf( '<a href="%s">%s</a>', esc_url( $author_uri ), esc_html( $author_name ) ),
			'homepage'      => esc_url_raw( $homepage ),
			'download_link' => ! empty( $update_data->download_url ) ? esc_url_raw( (string) $update_data->download_url ) : '',
			'requires'      => ! empty( $update_data->requires ) ? (string) $update_data->requires : ( $plugin_data['RequiresWP'] ?? '5.8' ),
			'tested'        => ! empty( $update_data->tested ) ? (string) $update_data->tested : '7.1',
			'requires_php'  => ! empty( $update_data->requires_php ) ? (string) $update_data->requires_php : ( $plugin_data['RequiresPHP'] ?? '7.4' ),
			'sections'      => (array) ( $update_data->sections ?? array() ),
			'banners'       => $this->resolve_assets( $this->get_default_banners(), $update_data->banners ?? null ),
			'icons'         => $this->resolve_assets( $this->get_default_icons(), $update_data->icons ?? null ),
		);
	}

	/**
	 * Handle manual "Check for Updates" action from the Plugins screen.
	 */
	public function maybe_force_update_check() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['bd_cities_check_update'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		check_admin_referer( 'bd_cities_check_update' );

		delete_site_transient( $this->cache_key );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();

		wp_safe_redirect( admin_url( 'plugins.php?bd_cities_checked=1' ) );
		exit;
	}

	/**
	 * Add a nonce-protected "Check for Updates" row meta link on the Plugins screen.
	 *
	 * @param array  $links Existing plugin row meta links.
	 * @param string $file  Plugin basename.
	 * @return array
	 */
	public function add_row_meta( array $links, $file ) {
		if ( $file === $this->plugin_slug && current_user_can( 'update_plugins' ) ) {
			$url     = wp_nonce_url( admin_url( 'plugins.php?bd_cities_check_update=1' ), 'bd_cities_check_update' );
			$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Check for Updates', 'bd-cities-for-woocommerce' ) . '</a>';
		}

		return $links;
	}

	/**
	 * Show feedback notice after a manual GitHub update check.
	 */
	public function render_update_check_notice() {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'plugins.php' !== $pagenow || empty( $_GET['bd_cities_checked'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}

		$transient = get_site_transient( 'update_plugins' );
		if ( is_object( $transient ) && ! empty( $transient->response[ $this->plugin_slug ]->new_version ) ) {
			$new_version = (string) $transient->response[ $this->plugin_slug ]->new_version;
			printf(
				'<div class="notice notice-info is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: New version available on GitHub. */
						__( 'BD Cities for WooCommerce update available from GitHub: version %s.', 'bd-cities-for-woocommerce' ),
						$new_version
					)
				)
			);
			return;
		}

		printf(
			'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
			esc_html(
				sprintf(
					/* translators: %s: Current installed plugin version. */
					__( 'BD Cities for WooCommerce is up to date (v%s).', 'bd-cities-for-woocommerce' ),
					$this->get_current_version()
				)
			)
		);
	}
}
