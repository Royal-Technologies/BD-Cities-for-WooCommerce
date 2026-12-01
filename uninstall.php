<?php
/**
 * Uninstall BD Cities for WooCommerce
 *
 * Removes plugin options and transients only when delete_on_uninstall is enabled.
 *
 * @package BD_Cities_For_WooCommerce
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings = get_option( 'bd_cities_settings', array() );

if ( is_array( $settings ) && ! empty( $settings['delete_on_uninstall'] ) && 'yes' === $settings['delete_on_uninstall'] ) {
	delete_option( 'bd_cities_settings' );
	delete_option( 'bd_cities_custom_data' );
}

delete_site_transient( 'bd_cities_github_update_info_cache' );
