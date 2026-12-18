<?php
/**
 * BD Cities for WooCommerce Admin UI & AJAX Endpoints
 *
 * Provides the WooCommerce > BD Cities admin dashboard for managing
 * Bangladesh districts, adding/editing/hiding custom cities, switching
 * 2-level and 3-level modes, presets, and JSON import/export.
 *
 * @package BD_Cities_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

class BD_Cities_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var BD_Cities_Admin|null
	 */
	private static $instance = null;

	/**
	 * Data manager instance.
	 *
	 * @var BD_Cities_Data
	 */
	private $data;

	/**
	 * Submenu page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Get singleton instance.
	 *
	 * @return BD_Cities_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->data = BD_Cities_Data::get_instance();

		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . BD_CITIES_BASENAME, array( $this, 'add_plugin_action_links' ) );

		// AJAX endpoints for Location Manager & Settings.
		add_action( 'wp_ajax_bd_cities_get_district_cities', array( $this, 'ajax_get_district_cities' ) );
		add_action( 'wp_ajax_bd_cities_add_city', array( $this, 'ajax_add_city' ) );
		add_action( 'wp_ajax_bd_cities_bulk_add_cities', array( $this, 'ajax_bulk_add_cities' ) );
		add_action( 'wp_ajax_bd_cities_rename_city', array( $this, 'ajax_rename_city' ) );
		add_action( 'wp_ajax_bd_cities_toggle_city', array( $this, 'ajax_toggle_city' ) );
		add_action( 'wp_ajax_bd_cities_delete_city', array( $this, 'ajax_delete_city' ) );
		add_action( 'wp_ajax_bd_cities_save_district', array( $this, 'ajax_save_district' ) );
		add_action( 'wp_ajax_bd_cities_toggle_district', array( $this, 'ajax_toggle_district' ) );
		add_action( 'wp_ajax_bd_cities_delete_district', array( $this, 'ajax_delete_district' ) );
		add_action( 'wp_ajax_bd_cities_save_settings', array( $this, 'ajax_save_settings' ) );
		add_action( 'wp_ajax_bd_cities_reset_custom', array( $this, 'ajax_reset_custom' ) );

		// Admin Post actions for file export/import & non-AJAX settings fallback.
		add_action( 'admin_post_bd_cities_export_json', array( $this, 'handle_export_json' ) );
		add_action( 'admin_post_bd_cities_import_json', array( $this, 'handle_import_json' ) );
		add_action( 'admin_post_bd_cities_save_settings_post', array( $this, 'handle_save_settings_post' ) );
	}

	/**
	 * Add WooCommerce submenu page.
	 */
	public function register_admin_menu() {
		$this->page_hook = (string) add_submenu_page(
			'woocommerce',
			__( 'BD Cities for WooCommerce', 'bd-cities-for-woocommerce' ),
			__( 'BD Cities', 'bd-cities-for-woocommerce' ),
			'manage_woocommerce',
			'bd-cities-for-woocommerce',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Add quick links on Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function add_plugin_action_links( array $links ) {
		$manage_url   = admin_url( 'admin.php?page=bd-cities-for-woocommerce' );
		$settings_url = admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=settings' );

		$custom_links = array(
			'<a href="' . esc_url( $manage_url ) . '">' . esc_html__( 'Cities Manager', 'bd-cities-for-woocommerce' ) . '</a>',
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'bd-cities-for-woocommerce' ) . '</a>',
		);

		return array_merge( $custom_links, $links );
	}

	/**
	 * Map a redirect notice code to its notification payload.
	 *
	 * @param string $notice_code Notice query parameter key.
	 * @return array|null
	 */
	private function get_notice_payload( $notice_code ) {
		$notice_messages = array(
			'import_success'      => array( 'type' => 'success', 'message' => __( 'Backup JSON imported successfully.', 'bd-cities-for-woocommerce' ) ),
			'import_missing'      => array( 'type' => 'error', 'message' => __( 'Please choose a valid JSON file to import.', 'bd-cities-for-woocommerce' ) ),
			'import_invalid_type' => array( 'type' => 'error', 'message' => __( 'Only .json backup files are allowed.', 'bd-cities-for-woocommerce' ) ),
			'import_invalid'      => array( 'type' => 'error', 'message' => __( 'The uploaded file is not a valid BD Cities backup JSON.', 'bd-cities-for-woocommerce' ) ),
			'settings_saved'      => array( 'type' => 'success', 'message' => __( 'Settings saved successfully.', 'bd-cities-for-woocommerce' ) ),
			'settings_error'      => array( 'type' => 'error', 'message' => __( 'No settings data was received. Please reload the page and try again.', 'bd-cities-for-woocommerce' ) ),
		);

		return isset( $notice_messages[ $notice_code ] ) ? $notice_messages[ $notice_code ] : null;
	}

	/**
	 * Enqueue admin CSS and JS on plugin page only.
	 *
	 * @param string $hook_suffix Current admin hook suffix.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'bd-cities-for-woocommerce' !== $current_page && $hook_suffix !== $this->page_hook && 'woocommerce_page_bd-cities-for-woocommerce' !== $hook_suffix ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice_code = isset( $_GET['bd_notice'] ) ? sanitize_key( wp_unslash( $_GET['bd_notice'] ) ) : '';

		wp_enqueue_style(
			'bd-cities-sweetalert2',
			BD_CITIES_URL . 'assets/lib/sweetalert2/sweetalert2.min.css',
			array(),
			'11.22.2'
		);

		wp_enqueue_style(
			'bd-cities-admin',
			BD_CITIES_URL . 'assets/css/admin.css',
			array( 'bd-cities-sweetalert2' ),
			BD_CITIES_VERSION
		);

		wp_enqueue_script(
			'bd-cities-sweetalert2',
			BD_CITIES_URL . 'assets/lib/sweetalert2/sweetalert2.all.min.js',
			array(),
			'11.22.2',
			true
		);

		wp_enqueue_script(
			'bd-cities-admin',
			BD_CITIES_URL . 'assets/js/admin.js',
			array( 'jquery', 'bd-cities-sweetalert2' ),
			BD_CITIES_VERSION,
			true
		);

		wp_localize_script(
			'bd-cities-admin',
			'bdCitiesAdmin',
			array(
				'ajaxUrl'       => admin_url( 'admin-ajax.php' ),
				'nonce'         => wp_create_nonce( 'bd_cities_admin_nonce' ),
				'initialNotice' => $this->get_notice_payload( $notice_code ),
				'i18n'          => array(
					'saving'              => __( 'Saving...', 'bd-cities-for-woocommerce' ),
					'savingText'          => __( 'Please wait while your changes are being saved.', 'bd-cities-for-woocommerce' ),
					'loading'             => __( 'Loading...', 'bd-cities-for-woocommerce' ),
					'savedTitle'          => __( 'Saved!', 'bd-cities-for-woocommerce' ),
					'successTitle'        => __( 'Success', 'bd-cities-for-woocommerce' ),
					'errorTitle'          => __( 'Error', 'bd-cities-for-woocommerce' ),
					'confirmTitle'        => __( 'Are you sure?', 'bd-cities-for-woocommerce' ),
					'renameDistrictTitle' => __( 'Rename District', 'bd-cities-for-woocommerce' ),
					'okBtn'               => __( 'OK', 'bd-cities-for-woocommerce' ),
					'confirmDeleteBtn'    => __( 'Yes, Delete', 'bd-cities-for-woocommerce' ),
					'confirmResetBtn'     => __( 'Yes, Reset', 'bd-cities-for-woocommerce' ),
					'saveSettingsBtn'     => __( 'Save Settings', 'bd-cities-for-woocommerce' ),
					'nameRequired'        => __( 'Please enter a valid name.', 'bd-cities-for-woocommerce' ),
					'citiesAndAreas'      => __( 'Cities & Areas', 'bd-cities-for-woocommerce' ),
					'modeTwoLevel'        => __( '2-Level', 'bd-cities-for-woocommerce' ),
					'modeThreeLevel'      => __( '3-Level', 'bd-cities-for-woocommerce' ),
					'errorGeneric'        => __( 'Something went wrong. Please try again.', 'bd-cities-for-woocommerce' ),
					'confirmDeleteCity'   => __( 'Permanently delete this custom city?', 'bd-cities-for-woocommerce' ),
					'confirmDeleteDist'   => __( 'Delete this custom district and all of its custom cities?', 'bd-cities-for-woocommerce' ),
					'confirmResetCustom'  => __( 'Reset all custom cities, districts, and renames back to default? This cannot be undone.', 'bd-cities-for-woocommerce' ),
					'confirmResetAll'     => __( 'Reset ALL settings and customizations back to factory defaults?', 'bd-cities-for-woocommerce' ),
					'enterNewName'        => __( 'Enter new name:', 'bd-cities-for-woocommerce' ),
					'noCitiesMatch'       => __( 'No cities match your search or filter.', 'bd-cities-for-woocommerce' ),
					'noDistrictMatch'     => __( 'No matching district found.', 'bd-cities-for-woocommerce' ),
					'builtinBadge'        => __( 'Built-in', 'bd-cities-for-woocommerce' ),
					'customBadge'         => __( 'Custom', 'bd-cities-for-woocommerce' ),
					'renamedBadge'        => __( 'Renamed', 'bd-cities-for-woocommerce' ),
					'hiddenBadge'         => __( 'Hidden', 'bd-cities-for-woocommerce' ),
					'renameBtn'           => __( 'Rename', 'bd-cities-for-woocommerce' ),
					'hideBtn'             => __( 'Hide', 'bd-cities-for-woocommerce' ),
					'restoreBtn'          => __( 'Restore', 'bd-cities-for-woocommerce' ),
					'deleteBtn'           => __( 'Delete', 'bd-cities-for-woocommerce' ),
					'saveBtn'             => __( 'Save', 'bd-cities-for-woocommerce' ),
					'cancelBtn'           => __( 'Cancel', 'bd-cities-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * Verify AJAX nonce and capability.
	 */
	private function verify_ajax_access() {
		check_ajax_referer( 'bd_cities_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'bd-cities-for-woocommerce' ) ), 403 );
		}
	}

	/**
	 * AJAX: Get cities and stats for a selected district.
	 */
	public function ajax_get_district_cities() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district_code = isset( $_POST['district_code'] ) ? $this->data->sanitize_district_code( wp_unslash( $_POST['district_code'] ) ) : 'BD-13';
		$cities        = $this->data->get_admin_cities( $district_code );

		wp_send_json_success(
			array(
				'district_code' => $district_code,
				'cities'        => $cities,
				'stats'         => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Add a single custom city.
	 */
	public function ajax_add_city() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district_code = isset( $_POST['district_code'] ) ? wp_unslash( $_POST['district_code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$city_name     = isset( $_POST['city_name'] ) ? wp_unslash( $_POST['city_name'] ) : '';

		$result = $this->data->add_city( $district_code, $city_name );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$clean_dist = $this->data->sanitize_district_code( $district_code );
		$message    = ( 'restored' === $result['status'] )
			? sprintf(
				/* translators: %s: City name. */
				__( 'Restored hidden city "%s".', 'bd-cities-for-woocommerce' ),
				$result['city']
			)
			: sprintf(
				/* translators: %s: City name. */
				__( 'Added "%s" successfully.', 'bd-cities-for-woocommerce' ),
				$result['city']
			);

		wp_send_json_success(
			array(
				'message' => $message,
				'cities'  => $this->data->get_admin_cities( $clean_dist ),
				'stats'   => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Bulk add cities.
	 */
	public function ajax_bulk_add_cities() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district_code = isset( $_POST['district_code'] ) ? wp_unslash( $_POST['district_code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$raw_cities    = isset( $_POST['cities_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cities_text'] ) ) : '';

		$result = $this->data->bulk_add_cities( $district_code, $raw_cities );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$clean_dist = $this->data->sanitize_district_code( $district_code );
		$message    = sprintf(
			/* translators: 1: Added count, 2: Restored count, 3: Skipped count. */
			__( 'Bulk import complete: %1$d added, %2$d restored, %3$d skipped (duplicates/empty).', 'bd-cities-for-woocommerce' ),
			$result['added'],
			$result['restored'],
			$result['skipped']
		);

		wp_send_json_success(
			array(
				'message' => $message,
				'cities'  => $this->data->get_admin_cities( $clean_dist ),
				'stats'   => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Rename city.
	 */
	public function ajax_rename_city() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district_code = isset( $_POST['district_code'] ) ? wp_unslash( $_POST['district_code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$original_name = isset( $_POST['original_name'] ) ? wp_unslash( $_POST['original_name'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$new_name      = isset( $_POST['new_name'] ) ? wp_unslash( $_POST['new_name'] ) : '';

		$result = $this->data->rename_city( $district_code, $original_name, $new_name );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$clean_dist = $this->data->sanitize_district_code( $district_code );
		wp_send_json_success(
			array(
				'message' => __( 'City name updated.', 'bd-cities-for-woocommerce' ),
				'cities'  => $this->data->get_admin_cities( $clean_dist ),
				'stats'   => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Hide or restore city.
	 */
	public function ajax_toggle_city() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district_code = isset( $_POST['district_code'] ) ? wp_unslash( $_POST['district_code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$original_name = isset( $_POST['original_name'] ) ? wp_unslash( $_POST['original_name'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$hide          = ! empty( $_POST['hide'] ) && '1' === (string) wp_unslash( $_POST['hide'] );

		$result = $this->data->toggle_city_visibility( $district_code, $original_name, $hide );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$clean_dist = $this->data->sanitize_district_code( $district_code );
		wp_send_json_success(
			array(
				'message' => $hide ? __( 'City hidden from checkout.', 'bd-cities-for-woocommerce' ) : __( 'City restored to checkout.', 'bd-cities-for-woocommerce' ),
				'cities'  => $this->data->get_admin_cities( $clean_dist ),
				'stats'   => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Delete custom city.
	 */
	public function ajax_delete_city() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$district_code = isset( $_POST['district_code'] ) ? wp_unslash( $_POST['district_code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$city_name     = isset( $_POST['city_name'] ) ? wp_unslash( $_POST['city_name'] ) : '';

		$result = $this->data->delete_custom_city( $district_code, $city_name );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$clean_dist = $this->data->sanitize_district_code( $district_code );
		wp_send_json_success(
			array(
				'message' => __( 'Custom city deleted.', 'bd-cities-for-woocommerce' ),
				'cities'  => $this->data->get_admin_cities( $clean_dist ),
				'stats'   => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Add or rename district.
	 */
	public function ajax_save_district() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$code = isset( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$name = isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '';

		$result = $this->data->save_district( $code, $name );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'   => __( 'District saved successfully.', 'bd-cities-for-woocommerce' ),
				'district'  => $result,
				'districts' => $this->data->get_admin_districts(),
				'stats'     => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Hide or restore district.
	 */
	public function ajax_toggle_district() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$code = isset( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$hide = ! empty( $_POST['hide'] ) && '1' === (string) wp_unslash( $_POST['hide'] );

		$result = $this->data->toggle_district_visibility( $code, $hide );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'   => $hide ? __( 'District hidden from checkout.', 'bd-cities-for-woocommerce' ) : __( 'District restored.', 'bd-cities-for-woocommerce' ),
				'districts' => $this->data->get_admin_districts(),
				'stats'     => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Delete custom district.
	 */
	public function ajax_delete_district() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$code   = isset( $_POST['code'] ) ? wp_unslash( $_POST['code'] ) : '';
		$result = $this->data->delete_custom_district( $code );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'   => __( 'Custom district deleted.', 'bd-cities-for-woocommerce' ),
				'districts' => $this->data->get_admin_districts(),
				'stats'     => $this->data->get_stats(),
			)
		);
	}

	/**
	 * AJAX: Save plugin settings.
	 */
	public function ajax_save_settings() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! isset( $_POST['settings'] ) || ! is_array( $_POST['settings'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No settings data was received. Please reload the page and try again.', 'bd-cities-for-woocommerce' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_settings = wp_unslash( $_POST['settings'] );
		$saved        = $this->data->save_settings( $raw_settings );

		wp_send_json_success(
			array(
				'message'          => __( 'Settings saved successfully.', 'bd-cities-for-woocommerce' ),
				'settings'         => $saved,
				'stats'            => $this->data->get_stats(),
				'active_districts' => $this->data->get_districts( false ),
			)
		);
	}

	/**
	 * Handle non-AJAX POST fallback for saving plugin settings.
	 */
	public function handle_save_settings_post() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'bd-cities-for-woocommerce' ) );
		}

		check_admin_referer( 'bd_cities_save_settings_post', 'bd_cities_settings_nonce' );

		$redirect_base = admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=settings' );

		if ( ! isset( $_POST['settings'] ) || ! is_array( $_POST['settings'] ) ) {
			wp_safe_redirect( add_query_arg( 'bd_notice', 'settings_error', $redirect_base ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw_settings = wp_unslash( $_POST['settings'] );
		$this->data->save_settings( $raw_settings );

		wp_safe_redirect( add_query_arg( 'bd_notice', 'settings_saved', $redirect_base ) );
		exit;
	}

	/**
	 * AJAX: Reset customizations or full factory reset.
	 */
	public function ajax_reset_custom() {
		$this->verify_ajax_access();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$reset_settings = ! empty( $_POST['reset_settings'] ) && '1' === (string) wp_unslash( $_POST['reset_settings'] );
		$this->data->reset_all( $reset_settings );

		wp_send_json_success(
			array(
				'message' => $reset_settings
					? __( 'All settings and custom locations have been reset to defaults.', 'bd-cities-for-woocommerce' )
					: __( 'All custom cities, districts, and renames have been reset.', 'bd-cities-for-woocommerce' ),
				'stats'   => $this->data->get_stats(),
			)
		);
	}

	/**
	 * Handle JSON export download.
	 */
	public function handle_export_json() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'bd-cities-for-woocommerce' ) );
		}

		check_admin_referer( 'bd_cities_export_json' );

		$payload  = $this->data->export_payload();
		$filename = 'bd-cities-backup-' . gmdate( 'Y-m-d' ) . '.json';

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );

		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * Handle JSON import upload.
	 */
	public function handle_import_json() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'bd-cities-for-woocommerce' ) );
		}

		check_admin_referer( 'bd_cities_import_json' );

		$redirect_base = admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=tools' );

		if ( empty( $_FILES['bd_cities_import_file']['tmp_name'] ) || ! empty( $_FILES['bd_cities_import_file']['error'] ) ) {
			wp_safe_redirect( add_query_arg( 'bd_notice', 'import_missing', $redirect_base ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$file_name = isset( $_FILES['bd_cities_import_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['bd_cities_import_file']['name'] ) ) : '';
		$ext       = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			wp_safe_redirect( add_query_arg( 'bd_notice', 'import_invalid_type', $redirect_base ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$raw_content = file_get_contents( $_FILES['bd_cities_import_file']['tmp_name'] );
		$result      = $this->data->import_payload( $raw_content );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'bd_notice', 'import_invalid', $redirect_base ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'bd_notice', 'import_success', $redirect_base ) );
		exit;
	}

	/**
	 * Render admin dashboard page.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'locations';
		if ( ! in_array( $active_tab, array( 'locations', 'settings', 'tools', 'guide' ), true ) ) {
			$active_tab = 'locations';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice_code = isset( $_GET['bd_notice'] ) ? sanitize_key( wp_unslash( $_GET['bd_notice'] ) ) : '';

		$settings       = $this->data->get_settings();
		$stats          = $this->data->get_stats();
		$presets        = $this->data->get_presets();
		$admin_dist     = $this->data->get_admin_districts();
		$active_dist    = $this->data->get_districts( false );
		$default_dist   = isset( $active_dist['BD-13'] ) ? 'BD-13' : (string) array_key_first( $active_dist );
		$initial_cities = '' !== $default_dist ? $this->data->get_admin_cities( $default_dist ) : array();
		$all_cities     = $this->data->get_all_active_cities();
		$docs_url       = BD_CITIES_URL . 'docs/index.html';
		$icon_url       = BD_CITIES_URL . 'assets/images/icon-128x128.png';
		?>
		<div class="wrap bd-cities-wrap">
			<div class="bd-cities-header">
				<div class="bd-cities-brand">
					<img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php esc_attr_e( 'BD Cities for WooCommerce', 'bd-cities-for-woocommerce' ); ?>" class="bd-cities-logo" />
					<div>
						<div class="bd-cities-title-row">
							<h1><?php esc_html_e( 'BD Cities for WooCommerce', 'bd-cities-for-woocommerce' ); ?></h1>
							<span class="bd-cities-pill">v<?php echo esc_html( BD_CITIES_VERSION ); ?></span>
							<span class="bd-cities-pill bd-cities-pill-free"><?php esc_html_e( '100% Free & Bangladesh Only', 'bd-cities-for-woocommerce' ); ?></span>
						</div>
						<p class="bd-cities-subtitle"><?php esc_html_e( 'Manage Bangladesh districts, custom checkout cities/thanas, and 3-level WooCommerce shipping zones.', 'bd-cities-for-woocommerce' ); ?></p>
					</div>
				</div>
				<div class="bd-cities-stats">
					<div class="bd-stat-box">
						<span class="bd-stat-val" id="bd-stat-districts"><?php echo esc_html( (string) $stats['districts'] ); ?></span>
						<span class="bd-stat-label"><?php esc_html_e( 'Active Districts', 'bd-cities-for-woocommerce' ); ?></span>
					</div>
					<div class="bd-stat-box">
						<span class="bd-stat-val" id="bd-stat-cities"><?php echo esc_html( (string) $stats['cities'] ); ?></span>
						<span class="bd-stat-label"><?php esc_html_e( 'Active Cities', 'bd-cities-for-woocommerce' ); ?></span>
					</div>
					<div class="bd-stat-box">
						<span class="bd-stat-val" id="bd-stat-custom"><?php echo esc_html( (string) $stats['custom_cities'] ); ?></span>
						<span class="bd-stat-label"><?php esc_html_e( 'Custom Added', 'bd-cities-for-woocommerce' ); ?></span>
					</div>
					<div class="bd-stat-box">
						<span class="bd-stat-val" id="bd-stat-mode"><?php echo esc_html( 'three_level' === $settings['mode'] ? __( '3-Level', 'bd-cities-for-woocommerce' ) : __( '2-Level', 'bd-cities-for-woocommerce' ) ); ?></span>
						<span class="bd-stat-label"><?php esc_html_e( 'Mode', 'bd-cities-for-woocommerce' ); ?></span>
					</div>
				</div>
			</div>

			<?php if ( '' !== $notice_code ) : ?>
				<?php $notice_payload = $this->get_notice_payload( $notice_code ); ?>
				<?php if ( null !== $notice_payload ) : ?>
					<noscript>
						<div class="notice notice-<?php echo esc_attr( $notice_payload['type'] ); ?> is-dismissible"><p><?php echo esc_html( $notice_payload['message'] ); ?></p></div>
					</noscript>
				<?php endif; ?>
			<?php endif; ?>

			<div id="bd-cities-toast" class="bd-cities-toast" role="status" aria-live="polite" style="display:none;"></div>

			<nav class="bd-cities-tabs" aria-label="<?php esc_attr_e( 'Plugin sections', 'bd-cities-for-woocommerce' ); ?>">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=locations' ) ); ?>" class="bd-tab <?php echo 'locations' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-location"></span> <?php esc_html_e( 'Cities & Districts', 'bd-cities-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=settings' ) ); ?>" class="bd-tab <?php echo 'settings' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e( 'Mode & Checkout Settings', 'bd-cities-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=tools' ) ); ?>" class="bd-tab <?php echo 'tools' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-database-export"></span> <?php esc_html_e( 'Import / Export & Reset', 'bd-cities-for-woocommerce' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=bd-cities-for-woocommerce&tab=guide' ) ); ?>" class="bd-tab <?php echo 'guide' === $active_tab ? 'is-active' : ''; ?>">
					<span class="dashicons dashicons-book"></span> <?php esc_html_e( 'Shipping Zone Guide & Docs', 'bd-cities-for-woocommerce' ); ?>
				</a>
			</nav>

			<div class="bd-cities-panel">
				<?php if ( 'locations' === $active_tab ) : ?>
					<div class="bd-grid-2">
						<div class="bd-card">
							<div class="bd-card-header">
								<h2><?php esc_html_e( 'Add Custom City / Area', 'bd-cities-for-woocommerce' ); ?></h2>
							</div>
							<div class="bd-form-group">
								<label for="bd-district-combobox-input"><?php esc_html_e( 'Select District / Zone', 'bd-cities-for-woocommerce' ); ?></label>
								<?php
								$district_options   = array();
								$default_dist_label = '';
								foreach ( $admin_dist as $d_row ) {
									$c_count = isset( $all_cities[ $d_row['code'] ] ) ? count( $all_cities[ $d_row['code'] ] ) : 0;
									$label   = $d_row['name'] . ' (' . $c_count . ')';
									if ( ! empty( $d_row['hidden'] ) ) {
										$label .= ' [' . __( 'Hidden', 'bd-cities-for-woocommerce' ) . ']';
									}
									$district_options[] = array(
										'code'  => $d_row['code'],
										'label' => $label,
									);
									if ( (string) $default_dist === (string) $d_row['code'] ) {
										$default_dist_label = $label;
									}
								}
								if ( '' === $default_dist_label && ! empty( $district_options ) ) {
									$default_dist_label = $district_options[0]['label'];
								}
								?>
								<div class="bd-combobox" id="bd-district-combobox">
									<input
										type="text"
										id="bd-district-combobox-input"
										class="bd-input bd-combobox-input"
										value="<?php echo esc_attr( $default_dist_label ); ?>"
										placeholder="<?php esc_attr_e( 'Type to search district / zone...', 'bd-cities-for-woocommerce' ); ?>"
										autocomplete="off"
										role="combobox"
										aria-autocomplete="list"
										aria-expanded="false"
										aria-controls="bd-district-combobox-list"
									/>
									<button
										type="button"
										class="bd-combobox-toggle"
										aria-label="<?php esc_attr_e( 'Toggle district list', 'bd-cities-for-woocommerce' ); ?>"
										tabindex="-1"
									>
										<span class="dashicons dashicons-arrow-down-alt2"></span>
									</button>
									<ul id="bd-district-combobox-list" class="bd-combobox-dropdown" role="listbox" style="display:none;"></ul>
									<select id="bd-district-select" class="bd-combobox-native" tabindex="-1" aria-hidden="true">
										<?php foreach ( $district_options as $d_opt ) : ?>
											<option value="<?php echo esc_attr( $d_opt['code'] ); ?>" <?php selected( $default_dist, $d_opt['code'] ); ?>>
												<?php echo esc_html( $d_opt['label'] ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<form id="bd-add-city-form" class="bd-inline-form">
								<input type="text" id="bd-new-city-name" class="bd-input" placeholder="<?php esc_attr_e( 'Enter city, thana, or area name (e.g. Uttara Sector 15)', 'bd-cities-for-woocommerce' ); ?>" required />
								<button type="submit" class="button button-primary bd-btn-primary">
									<span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Add City', 'bd-cities-for-woocommerce' ); ?>
								</button>
							</form>

							<details class="bd-bulk-details">
								<summary><?php esc_html_e( 'Bulk Add Multiple Cities (Comma or One Per Line)', 'bd-cities-for-woocommerce' ); ?></summary>
								<form id="bd-bulk-add-form" class="bd-bulk-form">
									<textarea id="bd-bulk-cities-text" rows="4" class="bd-input" placeholder="<?php esc_attr_e( "Purbachal Sector 1\nPurbachal Sector 2\nUttara Sector 16", 'bd-cities-for-woocommerce' ); ?>"></textarea>
									<button type="submit" class="button button-secondary"><?php esc_html_e( 'Bulk Add to Selected District', 'bd-cities-for-woocommerce' ); ?></button>
								</form>
							</details>
						</div>

						<div class="bd-card">
							<div class="bd-card-header">
								<h2><?php esc_html_e( 'Custom Districts & Sub-Zones', 'bd-cities-for-woocommerce' ); ?></h2>
								<button type="button" id="bd-toggle-district-manager" class="button button-secondary button-small">
									<?php esc_html_e( 'Manage All Districts', 'bd-cities-for-woocommerce' ); ?>
								</button>
							</div>
							<p class="description"><?php esc_html_e( 'Need a separate shipping zone like "Dhaka Sub-Area" or "Chattogram Metro"? Add your own district/zone below, then assign cities to it.', 'bd-cities-for-woocommerce' ); ?></p>
							<form id="bd-add-district-form" class="bd-inline-form" style="margin-top:12px;">
								<input type="text" id="bd-new-district-name" class="bd-input" placeholder="<?php esc_attr_e( 'New District / Sub-Zone Name', 'bd-cities-for-woocommerce' ); ?>" required />
								<button type="submit" class="button button-secondary"><?php esc_html_e( 'Create District', 'bd-cities-for-woocommerce' ); ?></button>
							</form>
							<div id="bd-district-manager-drawer" class="bd-drawer" style="display:none;">
								<table class="widefat striped bd-mini-table">
									<thead>
										<tr>
											<th><?php esc_html_e( 'Code', 'bd-cities-for-woocommerce' ); ?></th>
											<th><?php esc_html_e( 'District Name', 'bd-cities-for-woocommerce' ); ?></th>
											<th><?php esc_html_e( 'Actions', 'bd-cities-for-woocommerce' ); ?></th>
										</tr>
									</thead>
									<tbody id="bd-districts-tbody">
										<?php foreach ( $admin_dist as $d_row ) : ?>
											<tr data-code="<?php echo esc_attr( $d_row['code'] ); ?>" class="<?php echo ! empty( $d_row['hidden'] ) ? 'is-hidden-row' : ''; ?>">
												<td><code><?php echo esc_html( $d_row['code'] ); ?></code></td>
												<td>
													<span class="bd-dist-name"><?php echo esc_html( $d_row['name'] ); ?></span>
													<?php if ( 'custom' === $d_row['source'] ) : ?>
														<span class="bd-badge bd-badge-custom"><?php esc_html_e( 'Custom', 'bd-cities-for-woocommerce' ); ?></span>
													<?php endif; ?>
													<?php if ( ! empty( $d_row['hidden'] ) ) : ?>
														<span class="bd-badge bd-badge-hidden"><?php esc_html_e( 'Hidden', 'bd-cities-for-woocommerce' ); ?></span>
													<?php endif; ?>
												</td>
												<td class="bd-actions-cell">
													<button type="button" class="button-link bd-rename-dist"><?php esc_html_e( 'Rename', 'bd-cities-for-woocommerce' ); ?></button> |
													<button type="button" class="button-link bd-toggle-dist" data-hide="<?php echo ! empty( $d_row['hidden'] ) ? '0' : '1'; ?>">
														<?php echo ! empty( $d_row['hidden'] ) ? esc_html__( 'Restore', 'bd-cities-for-woocommerce' ) : esc_html__( 'Hide', 'bd-cities-for-woocommerce' ); ?>
													</button>
													<?php if ( 'custom' === $d_row['source'] ) : ?>
														| <button type="button" class="button-link bd-delete-dist bd-danger-link"><?php esc_html_e( 'Delete', 'bd-cities-for-woocommerce' ); ?></button>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						</div>
					</div>

					<div class="bd-card" style="margin-top:20px;">
						<div class="bd-toolbar">
							<div class="bd-toolbar-left">
								<h2 id="bd-current-district-heading">
									<?php
									$dist_title = isset( $active_dist[ $default_dist ] ) ? $active_dist[ $default_dist ] : $default_dist;
									echo esc_html( $dist_title ) . ' — ' . esc_html__( 'Cities & Areas', 'bd-cities-for-woocommerce' );
									?>
								</h2>
								<span class="bd-count-pill" id="bd-visible-city-count"><?php echo esc_html( (string) count( $initial_cities ) ); ?></span>
							</div>
							<div class="bd-toolbar-right">
								<input type="search" id="bd-city-search" class="bd-input bd-search-input" placeholder="<?php esc_attr_e( 'Search cities in this district...', 'bd-cities-for-woocommerce' ); ?>" />
								<select id="bd-city-filter" class="bd-input bd-filter-select">
									<option value="all"><?php esc_html_e( 'All Cities', 'bd-cities-for-woocommerce' ); ?></option>
									<option value="custom"><?php esc_html_e( 'Custom Only', 'bd-cities-for-woocommerce' ); ?></option>
									<option value="renamed"><?php esc_html_e( 'Renamed Only', 'bd-cities-for-woocommerce' ); ?></option>
									<option value="hidden"><?php esc_html_e( 'Hidden Only', 'bd-cities-for-woocommerce' ); ?></option>
								</select>
							</div>
						</div>

						<table class="widefat striped bd-cities-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'City / Area Name', 'bd-cities-for-woocommerce' ); ?></th>
									<th style="width:180px;"><?php esc_html_e( 'Status', 'bd-cities-for-woocommerce' ); ?></th>
									<th style="width:240px; text-align:right;"><?php esc_html_e( 'Actions', 'bd-cities-for-woocommerce' ); ?></th>
								</tr>
							</thead>
							<tbody id="bd-cities-tbody">
								<?php if ( empty( $initial_cities ) ) : ?>
									<tr><td colspan="3"><?php esc_html_e( 'No cities found in this district. Add one above!', 'bd-cities-for-woocommerce' ); ?></td></tr>
								<?php else : ?>
									<?php foreach ( $initial_cities as $city ) : ?>
										<tr data-original="<?php echo esc_attr( $city['original_name'] ); ?>" data-source="<?php echo esc_attr( $city['source'] ); ?>" data-renamed="<?php echo ! empty( $city['renamed'] ) ? '1' : '0'; ?>" data-hidden="<?php echo ! empty( $city['hidden'] ) ? '1' : '0'; ?>" class="<?php echo ! empty( $city['hidden'] ) ? 'is-hidden-row' : ''; ?>">
											<td>
												<strong class="bd-city-label"><?php echo esc_html( $city['name'] ); ?></strong>
												<?php if ( ! empty( $city['renamed'] ) ) : ?>
													<small class="bd-orig-note">(<?php echo esc_html( $city['original_name'] ); ?>)</small>
												<?php endif; ?>
											</td>
											<td>
												<?php if ( 'custom' === $city['source'] ) : ?>
													<span class="bd-badge bd-badge-custom"><?php esc_html_e( 'Custom', 'bd-cities-for-woocommerce' ); ?></span>
												<?php else : ?>
													<span class="bd-badge bd-badge-builtin"><?php esc_html_e( 'Built-in', 'bd-cities-for-woocommerce' ); ?></span>
												<?php endif; ?>
												<?php if ( ! empty( $city['renamed'] ) ) : ?>
													<span class="bd-badge bd-badge-renamed"><?php esc_html_e( 'Renamed', 'bd-cities-for-woocommerce' ); ?></span>
												<?php endif; ?>
												<?php if ( ! empty( $city['hidden'] ) ) : ?>
													<span class="bd-badge bd-badge-hidden"><?php esc_html_e( 'Hidden', 'bd-cities-for-woocommerce' ); ?></span>
												<?php endif; ?>
											</td>
											<td class="bd-actions-cell" style="text-align:right;">
												<button type="button" class="button button-small bd-rename-city"><?php esc_html_e( 'Rename', 'bd-cities-for-woocommerce' ); ?></button>
												<button type="button" class="button button-small bd-toggle-city" data-hide="<?php echo ! empty( $city['hidden'] ) ? '0' : '1'; ?>">
													<?php echo ! empty( $city['hidden'] ) ? esc_html__( 'Restore', 'bd-cities-for-woocommerce' ) : esc_html__( 'Hide', 'bd-cities-for-woocommerce' ); ?>
												</button>
												<?php if ( 'custom' === $city['source'] ) : ?>
													<button type="button" class="button button-small bd-delete-city bd-btn-danger"><?php esc_html_e( 'Delete', 'bd-cities-for-woocommerce' ); ?></button>
												<?php endif; ?>
											</td>
										</tr>
									<?php endforeach; ?>
								<?php endif; ?>
							</tbody>
						</table>
					</div>

				<?php elseif ( 'settings' === $active_tab ) : ?>
					<form id="bd-settings-form" class="bd-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="bd_cities_save_settings_post" />
						<?php wp_nonce_field( 'bd_cities_save_settings_post', 'bd_cities_settings_nonce' ); ?>
						<div class="bd-card">
							<h2><?php esc_html_e( '1. Location Mode (2-Level vs 3-Level Shipping Zones)', 'bd-cities-for-woocommerce' ); ?></h2>
							<div class="bd-mode-cards">
								<label class="bd-mode-card <?php echo 'two_level' === $settings['mode'] ? 'is-selected' : ''; ?>">
									<input type="radio" name="settings[mode]" value="two_level" <?php checked( $settings['mode'], 'two_level' ); ?> />
									<div>
										<strong><?php esc_html_e( '2-Level Mode: District + Searchable City Dropdown', 'bd-cities-for-woocommerce' ); ?></strong>
										<p><?php esc_html_e( 'Customers select their District in the State field, then choose their City / Thana / Area from a searchable dropdown. Use Dhaka Outside split to set separate Dhaka vs Outside Dhaka shipping zones.', 'bd-cities-for-woocommerce' ); ?></p>
									</div>
								</label>
								<label class="bd-mode-card <?php echo 'three_level' === $settings['mode'] ? 'is-selected' : ''; ?>">
									<input type="radio" name="settings[mode]" value="three_level" <?php checked( $settings['mode'], 'three_level' ); ?> />
									<div>
										<strong><?php esc_html_e( '3-Level Mode: Area, District inside WooCommerce State Field', 'bd-cities-for-woocommerce' ); ?></strong>
										<p><?php esc_html_e( 'Outputs "Area, District" directly inside WooCommerce States so you can assign different shipping rates to individual areas (e.g. Mirpur vs Savar vs Gazipur) in native WooCommerce Shipping Zones.', 'bd-cities-for-woocommerce' ); ?></p>
									</div>
								</label>
							</div>

							<div id="bd-three-level-options" class="bd-subbox" style="<?php echo 'three_level' === $settings['mode'] ? '' : 'display:none;'; ?>">
								<h3><?php esc_html_e( '3-Level Shipping Zone Options', 'bd-cities-for-woocommerce' ); ?></h3>
								<table class="form-table">
									<tr>
										<th scope="row"><?php esc_html_e( 'District Expansion Scope', 'bd-cities-for-woocommerce' ); ?></th>
										<td>
											<label><input type="radio" name="settings[three_level_scope]" value="selected" <?php checked( $settings['three_level_scope'], 'selected' ); ?> /> <?php esc_html_e( 'Expand Selected Districts Only (Recommended — keeps dropdown fast)', 'bd-cities-for-woocommerce' ); ?></label><br />
											<label><input type="radio" name="settings[three_level_scope]" value="all" <?php checked( $settings['three_level_scope'], 'all' ); ?> /> <?php esc_html_e( 'Expand All Active Districts into Areas', 'bd-cities-for-woocommerce' ); ?></label>
										</td>
									</tr>
									<tr id="bd-three-level-district-picker" style="<?php echo 'selected' === $settings['three_level_scope'] ? '' : 'display:none;'; ?>">
										<th scope="row"><?php esc_html_e( 'Districts to Expand into Areas', 'bd-cities-for-woocommerce' ); ?></th>
										<td>
											<div class="bd-picker-actions">
												<button type="button" class="button button-small" id="bd-3l-select-dhaka"><?php esc_html_e( 'Dhaka Only', 'bd-cities-for-woocommerce' ); ?></button>
												<button type="button" class="button button-small" id="bd-3l-select-all"><?php esc_html_e( 'Select All', 'bd-cities-for-woocommerce' ); ?></button>
												<button type="button" class="button button-small" id="bd-3l-clear"><?php esc_html_e( 'Clear', 'bd-cities-for-woocommerce' ); ?></button>
											</div>
											<div class="bd-checkbox-grid">
												<?php foreach ( $active_dist as $code => $name ) : ?>
													<label class="bd-check-chip">
														<input type="checkbox" name="settings[three_level_districts][]" value="<?php echo esc_attr( $code ); ?>" <?php checked( in_array( $code, $settings['three_level_districts'], true ) ); ?> />
														<span><?php echo esc_html( $name ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</td>
									</tr>
									<tr>
										<th scope="row"><?php esc_html_e( 'Label Format', 'bd-cities-for-woocommerce' ); ?></th>
										<td>
											<select name="settings[three_level_format]" class="bd-input-sm">
												<option value="city_district" <?php selected( $settings['three_level_format'], 'city_district' ); ?>><?php esc_html_e( 'City, District (e.g. Mirpur, Dhaka City)', 'bd-cities-for-woocommerce' ); ?></option>
												<option value="district_city" <?php selected( $settings['three_level_format'], 'district_city' ); ?>><?php esc_html_e( 'District - City (e.g. Dhaka City - Mirpur)', 'bd-cities-for-woocommerce' ); ?></option>
											</select>
										</td>
									</tr>
									<tr>
										<th scope="row"><?php esc_html_e( 'Checkout City Field Behavior', 'bd-cities-for-woocommerce' ); ?></th>
										<td>
											<select name="settings[three_level_city_behavior]" class="bd-input-sm">
												<option value="autofill_text" <?php selected( $settings['three_level_city_behavior'], 'autofill_text' ); ?>><?php esc_html_e( 'Auto-fill City from Selection (Keep Editable)', 'bd-cities-for-woocommerce' ); ?></option>
												<option value="hide_city" <?php selected( $settings['three_level_city_behavior'], 'hide_city' ); ?>><?php esc_html_e( 'Hide City Field & Auto-Save Selected Area', 'bd-cities-for-woocommerce' ); ?></option>
												<option value="keep_editable" <?php selected( $settings['three_level_city_behavior'], 'keep_editable' ); ?>><?php esc_html_e( 'Leave City Field Unchanged', 'bd-cities-for-woocommerce' ); ?></option>
											</select>
										</td>
									</tr>
								</table>
							</div>
						</div>

						<div class="bd-card" style="margin-top:20px;">
							<h2><?php esc_html_e( '2. Built-in Bangladesh Location Preset', 'bd-cities-for-woocommerce' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Choose which built-in Dhaka & Bangladesh area dataset to use as your base. Your custom-added cities are always preserved across preset changes.', 'bd-cities-for-woocommerce' ); ?></p>
							<div class="bd-preset-list">
								<?php foreach ( $presets as $p_key => $p_info ) : ?>
									<label class="bd-preset-item <?php echo $p_key === $settings['preset'] ? 'is-selected' : ''; ?>">
										<input type="radio" name="settings[preset]" value="<?php echo esc_attr( $p_key ); ?>" <?php checked( $settings['preset'], $p_key ); ?> />
										<div>
											<strong><?php echo esc_html( $p_info['label'] ); ?></strong>
											<p><?php echo esc_html( $p_info['description'] ); ?></p>
										</div>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="bd-card" style="margin-top:20px;">
							<h2><?php esc_html_e( '3. Checkout Field & UX Options', 'bd-cities-for-woocommerce' ); ?></h2>
							<table class="form-table">
								<tr>
									<th scope="row"><label for="bd-country-behavior"><?php esc_html_e( 'Country Field Behavior', 'bd-cities-for-woocommerce' ); ?></label></th>
									<td>
										<select id="bd-country-behavior" name="settings[country_behavior]" class="bd-input-sm">
											<option value="default" <?php selected( $settings['country_behavior'], 'default' ); ?>><?php esc_html_e( 'WooCommerce Default', 'bd-cities-for-woocommerce' ); ?></option>
											<option value="preselect_bd" <?php selected( $settings['country_behavior'], 'preselect_bd' ); ?>><?php esc_html_e( 'Pre-select Bangladesh (BD) if Unset', 'bd-cities-for-woocommerce' ); ?></option>
											<option value="lock_bd" <?php selected( $settings['country_behavior'], 'lock_bd' ); ?>><?php esc_html_e( 'Lock & Hide Country (Bangladesh Only Store)', 'bd-cities-for-woocommerce' ); ?></option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="bd-postcode-behavior"><?php esc_html_e( 'Postcode / ZIP Behavior (Bangladesh)', 'bd-cities-for-woocommerce' ); ?></label></th>
									<td>
										<select id="bd-postcode-behavior" name="settings[postcode_behavior]" class="bd-input-sm">
											<option value="default" <?php selected( $settings['postcode_behavior'], 'default' ); ?>><?php esc_html_e( 'WooCommerce Default (Required)', 'bd-cities-for-woocommerce' ); ?></option>
											<option value="optional" <?php selected( $settings['postcode_behavior'], 'optional' ); ?>><?php esc_html_e( 'Make Postcode Optional', 'bd-cities-for-woocommerce' ); ?></option>
											<option value="hide_bd" <?php selected( $settings['postcode_behavior'], 'hide_bd' ); ?>><?php esc_html_e( 'Hide Postcode Field for Bangladesh', 'bd-cities-for-woocommerce' ); ?></option>
										</select>
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="bd-state-label"><?php esc_html_e( 'District (State) Field Label', 'bd-cities-for-woocommerce' ); ?></label></th>
									<td>
										<input type="text" id="bd-state-label" name="settings[state_label]" value="<?php echo esc_attr( $settings['state_label'] ); ?>" class="regular-text" />
									</td>
								</tr>
								<tr>
									<th scope="row"><label for="bd-city-label"><?php esc_html_e( 'City / Area Field Label', 'bd-cities-for-woocommerce' ); ?></label></th>
									<td>
										<input type="text" id="bd-city-label" name="settings[city_label]" value="<?php echo esc_attr( $settings['city_label'] ); ?>" class="regular-text" />
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Field Order Priorities', 'bd-cities-for-woocommerce' ); ?></th>
									<td>
										<label><?php esc_html_e( 'District Priority:', 'bd-cities-for-woocommerce' ); ?> <input type="number" min="10" max="200" name="settings[state_priority]" value="<?php echo esc_attr( (string) $settings['state_priority'] ); ?>" class="small-text" /></label>
										&nbsp;&nbsp;
										<label><?php esc_html_e( 'City Priority:', 'bd-cities-for-woocommerce' ); ?> <input type="number" min="10" max="200" name="settings[city_priority]" value="<?php echo esc_attr( (string) $settings['city_priority'] ); ?>" class="small-text" /></label>
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Dropdown Options', 'bd-cities-for-woocommerce' ); ?></th>
									<td>
										<input type="hidden" name="settings[sort_cities]" value="no" />
										<label><input type="checkbox" name="settings[sort_cities]" value="yes" <?php checked( $settings['sort_cities'], 'yes' ); ?> /> <?php esc_html_e( 'Sort cities alphabetically (A-Z)', 'bd-cities-for-woocommerce' ); ?></label><br />
										<input type="hidden" name="settings[enable_select2]" value="no" />
										<label><input type="checkbox" name="settings[enable_select2]" value="yes" <?php checked( $settings['enable_select2'], 'yes' ); ?> /> <?php esc_html_e( 'Enable searchable dropdown (Select2 / Block Combobox)', 'bd-cities-for-woocommerce' ); ?></label>
									</td>
								</tr>
								<tr>
									<th scope="row"><?php esc_html_e( 'Data Retention on Uninstall', 'bd-cities-for-woocommerce' ); ?></th>
									<td>
										<input type="hidden" name="settings[delete_on_uninstall]" value="no" />
										<label><input type="checkbox" name="settings[delete_on_uninstall]" value="yes" <?php checked( $settings['delete_on_uninstall'], 'yes' ); ?> /> <?php esc_html_e( 'Delete all plugin settings and custom cities when uninstalling the plugin', 'bd-cities-for-woocommerce' ); ?></label>
									</td>
								</tr>
							</table>
							<p class="submit">
								<button type="submit" id="bd-save-settings-btn" class="button button-primary button-large"><?php esc_html_e( 'Save Settings', 'bd-cities-for-woocommerce' ); ?></button>
							</p>
						</div>
					</form>

				<?php elseif ( 'tools' === $active_tab ) : ?>
					<div class="bd-grid-2">
						<div class="bd-card">
							<h2><?php esc_html_e( 'Export Backup (JSON)', 'bd-cities-for-woocommerce' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Download all your plugin settings, custom districts, added cities, renamed cities, and hidden overrides as a portable JSON file.', 'bd-cities-for-woocommerce' ); ?></p>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:14px;">
								<input type="hidden" name="action" value="bd_cities_export_json" />
								<?php wp_nonce_field( 'bd_cities_export_json' ); ?>
								<button type="submit" class="button button-primary">
									<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Download Backup JSON', 'bd-cities-for-woocommerce' ); ?>
								</button>
							</form>
						</div>

						<div class="bd-card">
							<h2><?php esc_html_e( 'Import Backup (JSON)', 'bd-cities-for-woocommerce' ); ?></h2>
							<p class="description"><?php esc_html_e( 'Restore or copy custom cities and settings from another site using a previously exported BD Cities JSON file.', 'bd-cities-for-woocommerce' ); ?></p>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="margin-top:14px;">
								<input type="hidden" name="action" value="bd_cities_import_json" />
								<?php wp_nonce_field( 'bd_cities_import_json' ); ?>
								<input type="file" name="bd_cities_import_file" accept=".json,application/json" required />
								<button type="submit" class="button button-secondary" style="margin-top:10px;">
									<span class="dashicons dashicons-upload"></span> <?php esc_html_e( 'Import JSON File', 'bd-cities-for-woocommerce' ); ?>
								</button>
							</form>
						</div>
					</div>

					<div class="bd-card" style="margin-top:20px;">
						<h2><?php esc_html_e( 'Reset Customizations', 'bd-cities-for-woocommerce' ); ?></h2>
						<p class="description"><?php esc_html_e( 'Use these options if you want to revert custom city edits or start fresh with default settings.', 'bd-cities-for-woocommerce' ); ?></p>
						<div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:14px;">
							<button type="button" id="bd-reset-custom-btn" class="button button-secondary"><?php esc_html_e( 'Reset Custom Cities & Districts Only', 'bd-cities-for-woocommerce' ); ?></button>
							<button type="button" id="bd-reset-all-btn" class="button bd-btn-danger"><?php esc_html_e( 'Factory Reset Everything', 'bd-cities-for-woocommerce' ); ?></button>
						</div>
					</div>

				<?php else : ?>
					<div class="bd-grid-2 bd-guide-grid">
						<div class="bd-card bd-guide-card">
							<div class="bd-guide-card-header">
								<span class="bd-guide-header-icon" aria-hidden="true">
									<span class="dashicons dashicons-location-alt"></span>
								</span>
								<div>
									<h2><?php esc_html_e( 'How to Configure WooCommerce Shipping Zones', 'bd-cities-for-woocommerce' ); ?></h2>
									<p class="bd-guide-subtitle"><?php esc_html_e( 'Follow these quick steps to set up Inside/Outside Dhaka or per-area delivery rates.', 'bd-cities-for-woocommerce' ); ?></p>
								</div>
							</div>
							<ol class="bd-guide-steps">
								<li>
									<span class="bd-step-num" aria-hidden="true">1</span>
									<div class="bd-step-body">
										<strong><?php esc_html_e( 'Standard Inside Dhaka vs Outside Dhaka (2-Level Mode)', 'bd-cities-for-woocommerce' ); ?></strong>
										<p><?php esc_html_e( 'Keep the default "65 Zones: Dhaka City + Dhaka Outside" preset active. Go to WooCommerce → Settings → Shipping → Add shipping zone, select "Dhaka City, Bangladesh" for Zone 1, and select "Dhaka Outside, Bangladesh" or all remaining districts for Zone 2.', 'bd-cities-for-woocommerce' ); ?></p>
									</div>
								</li>
								<li>
									<span class="bd-step-num" aria-hidden="true">2</span>
									<div class="bd-step-body">
										<strong><?php esc_html_e( 'Per-Area / Upazila Shipping Charges (3-Level Mode)', 'bd-cities-for-woocommerce' ); ?></strong>
										<p><?php esc_html_e( 'Switch Mode to "3-Level Mode" under Mode & Checkout Settings and pick which districts should expand into areas (e.g. Dhaka City, Dhaka Outside). Then open WooCommerce Shipping Zones and target exact areas like "Mirpur, Dhaka City" or "Savar, Dhaka Outside".', 'bd-cities-for-woocommerce' ); ?></p>
									</div>
								</li>
								<li>
									<span class="bd-step-num" aria-hidden="true">3</span>
									<div class="bd-step-body">
										<strong><?php esc_html_e( 'Adding Your Own Cities', 'bd-cities-for-woocommerce' ); ?></strong>
										<p><?php esc_html_e( 'Open the "Cities & Districts" tab, pick any district, and add new areas individually or in bulk. Customizations are stored safely in the database and persist through GitHub plugin updates.', 'bd-cities-for-woocommerce' ); ?></p>
									</div>
								</li>
							</ol>
							<div class="bd-guide-card-footer">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>" class="bd-cta-secondary">
									<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Open WooCommerce Shipping Zones', 'bd-cities-for-woocommerce' ); ?></span>
								</a>
							</div>
						</div>

						<div class="bd-card bd-about-card">
							<div class="bd-about-hero">
								<div class="bd-about-hero-top">
									<img src="<?php echo esc_url( $icon_url ); ?>" alt="<?php esc_attr_e( 'Royal Technologies', 'bd-cities-for-woocommerce' ); ?>" class="bd-about-logo" />
									<div class="bd-about-hero-text">
										<span class="bd-about-eyebrow"><?php esc_html_e( 'Developed By', 'bd-cities-for-woocommerce' ); ?></span>
										<h2><?php esc_html_e( 'Royal Technologies', 'bd-cities-for-woocommerce' ); ?></h2>
										<p class="bd-about-tagline"><?php esc_html_e( 'About & GitHub Auto-Updates', 'bd-cities-for-woocommerce' ); ?></p>
									</div>
								</div>
								<div class="bd-about-badges">
									<span class="bd-about-pill">v<?php echo esc_html( BD_CITIES_VERSION ); ?></span>
									<span class="bd-about-pill bd-about-pill-verified">
										<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
										<span><?php esc_html_e( 'HPOS & Blocks Supported', 'bd-cities-for-woocommerce' ); ?></span>
									</span>
								</div>
							</div>

							<div class="bd-about-body">
								<div class="bd-about-meta-strip">
									<div class="bd-meta-box">
										<span class="bd-meta-icon" aria-hidden="true">
											<span class="dashicons dashicons-tag"></span>
										</span>
										<div class="bd-meta-text">
											<span class="bd-meta-label"><?php esc_html_e( 'Plugin Version', 'bd-cities-for-woocommerce' ); ?></span>
											<strong class="bd-meta-value">v<?php echo esc_html( BD_CITIES_VERSION ); ?></strong>
										</div>
									</div>
									<div class="bd-meta-box bd-meta-box-status">
										<span class="bd-meta-icon" aria-hidden="true">
											<span class="dashicons dashicons-yes-alt"></span>
										</span>
										<div class="bd-meta-text">
											<span class="bd-meta-label"><?php esc_html_e( 'WooCommerce HPOS & Blocks', 'bd-cities-for-woocommerce' ); ?></span>
											<strong class="bd-meta-value bd-meta-supported"><?php esc_html_e( 'Supported', 'bd-cities-for-woocommerce' ); ?></strong>
										</div>
									</div>
								</div>

								<div class="bd-contact-grid">
									<div class="bd-contact-tile bd-contact-tile-wide">
										<span class="bd-contact-icon" aria-hidden="true">
											<span class="dashicons dashicons-location"></span>
										</span>
										<span class="bd-contact-text">
											<span class="bd-contact-label"><?php esc_html_e( 'Address', 'bd-cities-for-woocommerce' ); ?></span>
											<span class="bd-contact-val">D - 408, Housing Estate, Kushtia -7000</span>
										</span>
									</div>

									<a href="mailto:info@royaltechbd.com" class="bd-contact-tile">
										<span class="bd-contact-icon" aria-hidden="true">
											<span class="dashicons dashicons-email-alt"></span>
										</span>
										<span class="bd-contact-text">
											<span class="bd-contact-label"><?php esc_html_e( 'Email', 'bd-cities-for-woocommerce' ); ?></span>
											<span class="bd-contact-val">info@royaltechbd.com</span>
										</span>
									</a>

									<a href="tel:01552333272" class="bd-contact-tile">
										<span class="bd-contact-icon" aria-hidden="true">
											<span class="dashicons dashicons-phone"></span>
										</span>
										<span class="bd-contact-text">
											<span class="bd-contact-label"><?php esc_html_e( 'Phone', 'bd-cities-for-woocommerce' ); ?></span>
											<span class="bd-contact-val">01552333272</span>
										</span>
									</a>

									<a href="https://www.royaltechbd.com" target="_blank" rel="noopener noreferrer" class="bd-contact-tile">
										<span class="bd-contact-icon" aria-hidden="true">
											<span class="dashicons dashicons-admin-site-alt3"></span>
										</span>
										<span class="bd-contact-text">
											<span class="bd-contact-label"><?php esc_html_e( 'Website', 'bd-cities-for-woocommerce' ); ?></span>
											<span class="bd-contact-val">www.royaltechbd.com</span>
										</span>
									</a>

									<a href="https://github.com/Royal-Technologies/BD-Cities-for-WooCommerce" target="_blank" rel="noopener noreferrer" class="bd-contact-tile">
										<span class="bd-contact-icon" aria-hidden="true">
											<svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">
												<path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27s1.36.09 2 .27c1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.01 8.01 0 0 0 16 8c0-4.42-3.58-8-8-8z"/>
											</svg>
										</span>
										<span class="bd-contact-text">
											<span class="bd-contact-label"><?php esc_html_e( 'GitHub Repository', 'bd-cities-for-woocommerce' ); ?></span>
											<span class="bd-contact-val">Royal-Technologies/BD-Cities-for-WooCommerce</span>
										</span>
									</a>
								</div>

								<div class="bd-about-actions">
									<a href="<?php echo esc_url( $docs_url ); ?>" target="_blank" rel="noopener noreferrer" class="bd-cta-primary">
										<span class="dashicons dashicons-book-alt" aria-hidden="true"></span>
										<span><?php esc_html_e( 'Open Interactive Documentation', 'bd-cities-for-woocommerce' ); ?></span>
										<span class="dashicons dashicons-external bd-cta-trailing" aria-hidden="true"></span>
									</a>
									<?php if ( current_user_can( 'update_plugins' ) ) : ?>
										<?php $check_update_url = wp_nonce_url( admin_url( 'plugins.php?bd_cities_check_update=1' ), 'bd_cities_check_update' ); ?>
										<a href="<?php echo esc_url( $check_update_url ); ?>" class="bd-cta-secondary">
											<span class="dashicons dashicons-update" aria-hidden="true"></span>
											<span><?php esc_html_e( 'Check for Updates', 'bd-cities-for-woocommerce' ); ?></span>
										</a>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
