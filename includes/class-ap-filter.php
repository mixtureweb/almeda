<?php
class AP_Filter {
    public function init(){
        add_shortcode('ap_catalog', [$this,'shortcode_catalog']);
    }
    public function shortcode_catalog($atts){
        $atts = shortcode_atts([ 'root'=>'', 'per_page'=>'', 'ajax'=>'' ], $atts, 'ap_catalog');
        ob_start();
        echo '<div id="ap-catalog" class="ap-catalog">';
        echo '<div class="ap-catalog__filters">[filters UI here]</div>';
        echo '<div class="ap-catalog__results" data-endpoint="'.esc_url(rest_url('ap/v1/search')).'">Loading…</div>';
        echo '</div>';
        wp_enqueue_script('ap-filter', AP_PLUGIN_URL.'assets/filter.js', ['wp-api-fetch'], '1.0.0', true);
        wp_enqueue_style('ap-filter', AP_PLUGIN_URL.'assets/filter.css', [], '1.0.0');
        return ob_get_clean();
    }
}