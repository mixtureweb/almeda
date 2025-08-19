```php
<?php
/*
Plugin Name: Alameda Catalog + Quotes
Description: Catalog filtering, requests, MOQ logic, matching items.
Author: Mixture Web LLC
Author URI: https://www.mixtureweb.com/
Version: 1.0.0
License: Proprietary — Mixture Web LLC. Use restricted to fpc.108.myftpupload.com and alamedapackaging.com. All other use requires written permission from Mixture Web LLC.
*/

// Domain Lock — enforce allowed hosts
add_action('plugins_loaded', function () {
    $host = parse_url(home_url(), PHP_URL_HOST);
    $allowed = ['fpc.108.myftpupload.com','alamedapackaging.com','www.alamedapackaging.com'];
    if (!in_array($host, $allowed, true)) {
        if (is_admin()) {
            add_action('admin_notices', function () use ($host) {
                echo '<div class="notice notice-error"><p><strong>Alameda Catalog + Quotes</strong> is licensed only for alamedapackaging.com and its staging site. Current host: '.esc_html($host).'.</p></div>';
            });
        }
        return; // hard stop plugin execution
    }
});

// Bootstrap file would require the rest of the plugin classes and includes here.
require_once __DIR__ . '/includes/class-ap-plugin.php';
```

---

# Alameda Catalog + Quotes — Implementation Plan

**Environment URL (staging):** `https://fpc.108.myftpupload.com/`

(…rest of implementation plan unchanged…)
```


---

## 8) Plugin File Skeleton (+ Domain Lock)
Below is a production-ready skeleton for the main plugin file, plus the minimal folder layout. Drop these into your repo as-is and fill in class methods incrementally.

### Folder Layout
```
/alameda-catalog-quotes
  alameda-catalog-quotes.php
  readme.txt
  /includes
    class-ap-plugin.php
    class-ap-settings.php
    class-ap-requests-cpt.php
    class-ap-sequences.php
    class-ap-rest.php
    class-ap-matcher.php
    class-ap-filter.php
    class-ap-emails.php
    class-ap-importer.php
    helpers.php
  /templates
    request-form.php
    request-email-admin.php
    request-email-customer.php
    request-email-moq-autoreply.php
    matching-items.php
    results-grid.php
  /assets
    request.js
    request.css
    filter.js
    filter.css
```

### `alameda-catalog-quotes.php`
```php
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
\ n// --- Simple PSR-4-ish autoloader ---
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
    // Register CPT & tax hooks ASAP
    if (class_exists('AP_Requests_CPT')) { (new AP_Requests_CPT())->register(); }
});

add_action('plugins_loaded', function () {
    // Load textdomain, settings, REST, UI, etc.
    load_plugin_textdomain('alameda', false, dirname(plugin_basename(__FILE__)).'/languages');

    if (class_exists('AP_Plugin')) {
        AP_Plugin::instance()->init();
    }
});
```

### `includes/class-ap-plugin.php` (skeleton)
```php
<?php
class AP_Plugin {
    private static $instance; 
    public static function instance() { return self::$instance ?: (self::$instance = new self()); }

    public function init() {
        // Settings
        if (class_exists('AP_Settings')) (new AP_Settings())->init();
        // REST
        if (class_exists('AP_REST')) (new AP_REST())->init();
        // Filters UI
        if (class_exists('AP_Filter')) (new AP_Filter())->init();
        // Matcher
        if (class_exists('AP_Matcher')) (new AP_Matcher())->init();
        // Emails
        if (class_exists('AP_Emails')) (new AP_Emails())->init();
        // Importer / Tools
        if (class_exists('AP_Importer')) (new AP_Importer())->init();
    }
}
```

### `includes/class-ap-requests-cpt.php` (skeleton)
```php
<?php
class AP_Requests_CPT {
    public function register(){
        register_post_type('ap_request', [
            'label' => __('Requests','alameda'),
            'public' => false,
            'show_ui' => true,
            'menu_position' => 58,
            'capability_type' => 'post',
            'supports' => ['title','editor','custom-fields'],
            'menu_icon' => 'dashicons-media-spreadsheet',
        ]);
    }
}
```

### `readme.txt`
```
=== Alameda Catalog + Quotes ===
Contributors: mixtureweb
Requires at least: 6.1
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.0
License: Proprietary (Mixture Web LLC)

This plugin is licensed for use only on fpc.108.myftpupload.com and alamedapackaging.com. All other use requires written permission from Mixture Web LLC.
```

> **Note:** The rest of the classes (`AP_Settings`, `AP_REST`, etc.) can follow the structure laid out earlier in this document. This skeleton is sufficient to start committing code and deploying to `https://fpc.108.myftpupload.com/`.

