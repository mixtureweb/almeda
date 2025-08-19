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