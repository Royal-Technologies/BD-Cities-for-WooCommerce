<?php
if (!defined('ABSPATH')) { exit; }

add_action('admin_menu', function () {
    if (!(true)) { return; }
    // Skip duplicate menu if already registered (e.g. Post2Social + Pro).
    if (isset($GLOBALS['submenu']['woocommerce'])) {
        foreach ($GLOBALS['submenu']['woocommerce'] as $item) {
            if (isset($item[2]) && $item[2] === 'bd-cities-for-woocommerce-about') { return; }
        }
    }
    add_submenu_page(
        'woocommerce',
        'BD Cities for WooCommerce — About Royal Technologies',
        'BD Cities About',
        'manage_woocommerce',
        'bd-cities-for-woocommerce-about',
        function () {
            require_once __DIR__ . '/class-royal-hub-client.php';
            require_once __DIR__ . '/class-royal-hub-about.php';
            $plugin_main = dirname(dirname(__DIR__)) . '/bd-cities-for-woocommerce.php';
            $ver = '26.12.24';
            echo '<div class="wrap">';
            Royal_Hub_About::render([
                'slug'       => 'bd-cities-for-woocommerce',
                'name'       => 'BD Cities for WooCommerce',
                'version'    => $ver,
                'logo_url'   => plugins_url('includes/royal-hub/royal-logo.png', $plugin_main),
                'plugin_url' => 'https://www.royaltechbd.com/plugins/',
                'license'    => 'free',
            ]);
            echo '</div>';
        }
    );
}, 99);

add_filter('plugin_action_links_' . plugin_basename(dirname(dirname(__DIR__)) . '/bd-cities-for-woocommerce.php'), function ($links) {
    $url = admin_url('admin.php?page=bd-cities-for-woocommerce-about');
    if ('woocommerce' === 'options-general.php') {
        $url = admin_url('options-general.php?page=bd-cities-for-woocommerce-about');
    }
    $links[] = '<a href="' . esc_url($url) . '">About</a>';
    return $links;
});
