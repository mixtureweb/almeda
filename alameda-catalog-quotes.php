<?php
/**
 * Plugin Name: Alameda Catalog + Quotes
 * Description: Catalog filtering, request forms with MOQ logic, matching items by neck finish, and sequential quote numbers.
 * Author: Mixture Web LLC
 * Author URI: https://www.mixtureweb.com/
 * Version: 1.0.0
 * Requires at least: 6.1
 * Requires PHP: 7.4
 * Text Domain: alameda
 * License: Proprietary — Mixture Web LLC. Use restricted to fpc.108.myftpupload.com and alamedapackaging.com. All other use requires written permission from Mixture Web LLC.
 */

if (!defined('ABSPATH')) { exit; }

// --- Domain Lock (legal terms are primary; this is a technical gate) ---
add_action('plugins_loaded', function () {
    $host = parse_url(home_url(), PHP_URL_HOST);
    $allowed = ['fpc.108.myftpupload.com','alamedapackaging.com','www.alamedapackaging.com'];
    if (!in_array($host, $allowed, true)) {
        if (is_admin()) {
            add_action('admin_notices', function () use ($host) {
                echo '<div class="notice notice-error"><p><strong>Alameda Catalog + Quotes</strong> is licensed only for alamedapackaging.com and its staging site. Current host: '.esc_html($host).'.</p></div>';
            });
        }
        return; // Stop loading on unauthorized domains
    }
});

// --- Constants ---
define('AP_PLUGIN_FILE', __FILE__);
define('AP_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AP_PLUGIN_URL', plugin_dir_url(__FILE__));

// --- Simple autoloader ---
spl_autoload_register(function ($class) {
    if (strpos($class, 'AP_') !== 0) return;
    $file = AP_PLUGIN_DIR.'includes/'.strtolower(str_replace('_','-',$class)).'.php';
    if (file_exists($file)) require_once $file;
});

// --- Activation/Deactivation ---
register_activation_hook(__FILE__, function () {
    // Ensure WooCommerce
    if (!class_exists('WooCommerce')) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(__('Alameda Catalog + Quotes requires WooCommerce to be active.', 'alameda'));
    }
    // Create/upgrade DB tables
    ap_install_tables();
    // Seed sequences
    ap_seed_sequences();
});

function ap_install_tables() {
    global $wpdb; $charset_collate = $wpdb->get_charset_collate();
    require_once ABSPATH.'wp-admin/includes/upgrade.php';

    $requests = "CREATE TABLE {$wpdb->prefix}ap_requests (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      post_id BIGINT UNSIGNED NOT NULL,
      request_type VARCHAR(20) NOT NULL,
      quote_number INT UNSIGNED NULL,
      customer_name VARCHAR(200) NOT NULL,
      customer_email VARCHAR(200) NOT NULL,
      customer_phone VARCHAR(50) NULL,
      company VARCHAR(200) NULL,
      estimated_first_order_qty VARCHAR(50) NOT NULL,
      estimated_first_order_qty_num INT NULL,
      status VARCHAR(30) NOT NULL DEFAULT 'received',
      created_at DATETIME NOT NULL,
      PRIMARY KEY (id),
      KEY post_id (post_id),
      KEY quote_number (quote_number)
    ) $charset_collate;";

    $items = "CREATE TABLE {$wpdb->prefix}ap_request_items (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      request_id BIGINT UNSIGNED NOT NULL,
      product_id BIGINT UNSIGNED NULL,
      style_number VARCHAR(100) NOT NULL,
      description TEXT NULL,
      requested_qty INT UNSIGNED NOT NULL,
      neck_finish VARCHAR(50) NULL,
      created_at DATETIME NOT NULL,
      PRIMARY KEY (id),
      KEY request_id (request_id),
      KEY product_id (product_id),
      KEY style_number (style_number)
    ) $charset_collate;";

    $seq = "CREATE TABLE {$wpdb->prefix}ap_sequences (
      name VARCHAR(64) NOT NULL,
      current INT UNSIGNED NOT NULL DEFAULT 0,
      PRIMARY KEY (name)
    ) $charset_collate;";

    dbDelta($requests);
    dbDelta($items);
    dbDelta($seq);
}

function ap_seed_sequences() {
    global $wpdb; $table = $wpdb->prefix.'ap_sequences';
    $wpdb->query($wpdb->prepare(
        "INSERT INTO $table (name,current) VALUES (%s,%d)
         ON DUPLICATE KEY UPDATE current = current",
        'quote', 35000
    ));
}

// --- Bootstrap plugin services ---
add_action('init', function () {
    if (class_exists('AP_Requests_CPT')) { (new AP_Requests_CPT())->register(); }
});

add_action('plugins_loaded', function () {
    load_plugin_textdomain('alameda', false, dirname(plugin_basename(__FILE__)).'/languages');
    if (class_exists('AP_Plugin')) { AP_Plugin::instance()->init(); }
});
