<?php
class AP_Importer {
    public function init(){
        add_action('admin_menu', [$this,'menu']);
    }
    public function menu(){
        add_submenu_page('woocommerce', __('Alameda Tools','alameda'), __('Alameda Tools','alameda'),
            'manage_woocommerce','ap-tools', [$this,'render']);
    }
    public function render(){
        echo '<div class="wrap"><h1>Alameda — Tools</h1>';
        echo '<p>Backfill global attributes, normalize neck finish, and style numbers (coming soon).</p>';
        echo '</div>';
    }
}