<?php
class AP_Settings {
    const OPTION = 'ap_settings';

    public function init() {
        add_action('admin_menu', [$this,'menu']);
        add_action('admin_init', [$this,'register']);
    }

    public function menu() {
        add_submenu_page(
            'woocommerce',
            __('Alameda','alameda'),
            __('Alameda','alameda'),
            'manage_woocommerce',
            'ap-settings',
            [$this,'render']
        );
    }

    public function register() {
        register_setting(self::OPTION, self::OPTION);
        add_settings_section('ap_moq', __('MOQ & Auto-Reply','alameda'), '__return_false', 'ap-settings');
        add_settings_field('moq_enabled', __('Enable MOQ logic','alameda'), [$this,'field_checkbox'], 'ap-settings','ap_moq',['key'=>'moq_enabled']);
        add_settings_field('moq_threshold', __('MOQ threshold','alameda'), [$this,'field_number'], 'ap-settings','ap_moq',['key'=>'moq_threshold', 'min'=>1]);
        add_settings_field('admin_recipients', __('Admin recipients','alameda'), [$this,'field_text'], 'ap-settings','ap_moq',['key'=>'admin_recipients']);
        add_settings_field('email_templates', __('Email templates (JSON)','alameda'), [$this,'field_textarea'], 'ap-settings','ap_moq',['key'=>'email_templates']);

        add_settings_section('ap_matching', __('Matching Items','alameda'), '__return_false', 'ap-settings');
        add_settings_field('closures_categories', __('Closure categories (comma-separated slugs)','alameda'), [$this,'field_text'], 'ap-settings','ap_matching',['key'=>'closures_categories']);
        add_settings_field('attr_neck_finish', __('Neck finish attribute slug','alameda'), [$this,'field_text'], 'ap-settings','ap_matching',['key'=>'attr_neck_finish']);

        add_settings_section('ap_filter', __('Catalog & Filters','alameda'), '__return_false', 'ap-settings');
        add_settings_field('ajax', __('Enable AJAX filtering','alameda'), [$this,'field_checkbox'], 'ap-settings','ap_filter',['key'=>'filter.ajax']);
        add_settings_field('per_page', __('Results per page','alameda'), [$this,'field_number'], 'ap-settings','ap_filter',['key'=>'filter.per_page', 'min'=>1]);
        add_settings_field('attrs', __('Filter attributes (comma-separated)','alameda'), [$this,'field_text'], 'ap-settings','ap_filter',['key'=>'filter.attrs']);
    }

    private function defaults() {
        return [
            'moq_enabled' => true,
            'moq_threshold' => 1000,
            'admin_recipients' => get_option('admin_email'),
            'email_templates' => json_encode([
                'moq_subject' => 'Regarding your request (below MOQ)',
                'moq_body' => '<p>Hi {customer_name}, your estimated first order quantity of {estimate} is below our MOQ of 1000.</p>',
                'customer_subject' => 'We received your request #{request_id}',
                'customer_body' => '<p>Thanks, we have your request. Quote #: {quote_number}</p>',
                'admin_subject' => 'New {request_type} request #{request_id}',
                'admin_body' => '<p>Items: {items_table}</p>',
            ]),
            'closures_categories' => 'caps,sprayers,pumps,treatment-pumps',
            'attr_neck_finish' => 'pa_neck_finish',
            'filter' => ['ajax'=>True, 'per_page'=>24, 'attrs'=>'pa_capacity,pa_style,pa_type,pa_color']
        ];
    }

    private function get() {
        $opt = get_option(self::OPTION, []);
        return wp_parse_args($opt, $this->defaults());
    }

    public function render() {
        echo '<div class="wrap"><h1>Alameda — Settings</h1><form method="post" action="options.php">';
        settings_fields(self::OPTION);
        do_settings_sections('ap-settings');
        submit_button();
        echo '</form></div>';
    }

    // --- Field helpers ---
    public function field_checkbox($args){ $opt=$this->get(); $key=$args['key']; $val=$this->dot($opt,$key); echo '<input type="checkbox" name="'.esc_attr(self::OPTION).'['.esc_attr($key).']" value="1" '.checked($val,1,false).' />'; }
    public function field_number($args){ $opt=$this->get(); $key=$args['key']; $min=intval($args['min']??0); $val=esc_attr($this->dot($opt,$key)); echo '<input type="number" min="'.$min.'" name="'.esc_attr(self::OPTION).'['.esc_attr($key).']" value="'.$val.'" />'; }
    public function field_text($args){ $opt=$this->get(); $key=$args['key']; $val=esc_attr($this->dot($opt,$key)); echo '<input type="text" class="regular-text" name="'.esc_attr(self::OPTION).'['.esc_attr($key).']" value="'.$val.'" />'; }
    public function field_textarea($args){ $opt=$this->get(); $key=$args['key']; $val=esc_textarea($this->dot($opt,$key)); echo '<textarea rows="8" class="large-text code" name="'.esc_attr(self::OPTION).'['.esc_attr($key).']">'.$val.'</textarea>'; }

    private function dot($arr,$path){
        $parts = explode('.', $path);
        $cur = $arr;
        foreach($parts as $p){
            if(is_array($cur) && isset($cur[$p])){ $cur = $cur[$p]; } else { return ''; }
        }
        return $cur;
    }
}