<?php
class AP_Matcher {
    public function init(){
        add_shortcode('ap_matching_items', [$this,'shortcode_matching']);
        add_action('woocommerce_after_single_product_summary', [$this,'auto_block'], 15);
    }
    public function shortcode_matching($atts){
        $atts = shortcode_atts(['product_id'=>'','max'=>24], $atts, 'ap_matching_items');
        // TODO: Query closures by neck finish and render template
        ob_start();
        echo '<div class="ap-matching">[matching items will render here]</div>';
        wp_enqueue_style('ap-filter', AP_PLUGIN_URL.'assets/filter.css', [], '1.0.0');
        return ob_get_clean();
    }
    public function auto_block(){
        if (!is_product()) return;
        echo do_shortcode('[ap_matching_items]');
    }
}