<?php
/**
 * Plugin Name: BD Cities for WooCommerce
 * Plugin URI: https://github.com/Royal-Technologies/BD-Cities-for-WooCommerce
 * Update URI: https://github.com/Royal-Technologies/BD-Cities-for-WooCommerce
 * Description: Manage Bangladesh districts, searchable checkout cities/thanas, custom user areas, and 3-level WooCommerce shipping zones.
 * Version: 26.12.24
 * Author: Royal Technologies
 * Author URI: https://www.royaltechbd.com
 * Text Domain: bd-cities-for-woocommerce
 * Domain Path: /languages
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 5.8
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * WC tested up to: 11.3
 *
 * @package BD_Cities_For_WooCommerce
 */

defined( 'ABSPATH' ) || exit;

// Define plugin constants.
if ( ! defined( 'BD_CITIES_VERSION' ) ) {
	$bd_cities_plugin_data = get_file_data(
		__FILE__,
		array(
			'version' => 'Version',
		)
	);
	define(
		'BD_CITIES_VERSION',
		! empty( $bd_cities_plugin_data['version'] ) ? $bd_cities_plugin_data['version'] : '26.12.18.4'
	);
}

define( 'BD_CITIES_FILE', __FILE__ );
define( 'BD_CITIES_PATH', plugin_dir_path( __FILE__ ) );
define( 'BD_CITIES_URL', plugin_dir_url( __FILE__ ) );
define( 'BD_CITIES_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin bootstrap class.
 */
final class BD_Cities_For_WooCommerce {

	/**
	 * Singleton instance.
	 *
	 * @var BD_Cities_For_WooCommerce|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return BD_Cities_For_WooCommerce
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
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'before_woocommerce_init', array( $this, 'declare_wc_compatibility' ) );
		add_action( 'plugins_loaded', array( $this, 'init' ), 20 );

		register_activation_hook( BD_CITIES_FILE, array( $this, 'activate' ) );
	}

	/**
	 * Load plugin translations.
	 */
	public function load_textdomain() {
		load_plugin_textdomain(
			'bd-cities-for-woocommerce',
			false,
			dirname( BD_CITIES_BASENAME ) . '/languages'
		);
	}

	/**
	 * Declare WooCommerce HPOS and Cart/Checkout Blocks compatibility.
	 */
	public function declare_wc_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BD_CITIES_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', BD_CITIES_FILE, true );
		}
	}

	/**
	 * Initialize plugin modules once WooCommerce is loaded.
	 */
	public function init() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
			return;
		}

		require_once BD_CITIES_PATH . 'includes/class-bd-cities-data.php';
		require_once BD_CITIES_PATH . 'includes/class-bd-cities-checkout.php';
		require_once BD_CITIES_PATH . 'includes/class-bd-cities-admin.php';

		BD_Cities_Data::get_instance();
		BD_Cities_Checkout::get_instance();

		if ( is_admin() ) {
			BD_Cities_Admin::get_instance();
		}
	}

	/**
	 * Seed default options upon first activation.
	 */
	public function activate() {
		require_once BD_CITIES_PATH . 'includes/class-bd-cities-data.php';
		$data = BD_Cities_Data::get_instance();

		if ( false === get_option( BD_Cities_Data::OPTION_SETTINGS, false ) ) {
			update_option( BD_Cities_Data::OPTION_SETTINGS, $data->get_default_settings() );
		}

		if ( false === get_option( BD_Cities_Data::OPTION_CUSTOM_DATA, false ) ) {
			update_option( BD_Cities_Data::OPTION_CUSTOM_DATA, $data->get_default_custom_data() );
		}
	}

	/**
	 * Admin notice when WooCommerce is inactive.
	 */
	public function woocommerce_missing_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'BD Cities for WooCommerce requires WooCommerce to be installed and active.', 'bd-cities-for-woocommerce' ); ?></p>
		</div>
		<?php
	}
}

/**
 * Return main plugin instance.
 *
 * @return BD_Cities_For_WooCommerce
 */
function bd_cities_for_woocommerce() {
	return BD_Cities_For_WooCommerce::get_instance();
}

bd_cities_for_woocommerce();

// Initialize GitHub Auto-Updater.
require_once BD_CITIES_PATH . 'includes/class-bd-cities-updater.php';

/**
 * Boot GitHub auto-updater.
 */
function bd_cities_initialize_updater() {
	if ( class_exists( 'BD_Cities_Updater' ) ) {
		$update_url = 'https://raw.githubusercontent.com/Royal-Technologies/BD-Cities-for-WooCommerce/main/bd-cities-for-woocommerce.json';
		new BD_Cities_Updater( BD_CITIES_FILE, $update_url );
	}
}
add_action( 'init', 'bd_cities_initialize_updater' );

// Royal Hub About Page
if (is_admin() && file_exists(__DIR__ . '/includes/royal-hub/register-about.php')) {
    require_once __DIR__ . '/includes/royal-hub/register-about.php';
}
