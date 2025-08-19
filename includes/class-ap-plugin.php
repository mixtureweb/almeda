<?php
class AP_Plugin {
    private static $instance;
    public static function instance() { return self::$instance ?: (self::$instance = new self()); }

    public function init() {
        if (class_exists('AP_Settings')) (new AP_Settings())->init();
        if (class_exists('AP_REST')) (new AP_REST())->init();
        if (class_exists('AP_Filter')) (new AP_Filter())->init();
        if (class_exists('AP_Matcher')) (new AP_Matcher())->init();
        if (class_exists('AP_Emails')) (new AP_Emails())->init();
        if (class_exists('AP_Importer')) (new AP_Importer())->init();
    }
}