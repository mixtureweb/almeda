<?php
class AP_REST {
    public function init(){
        add_action('rest_api_init', [$this,'routes']);
    }
    public function routes(){
        register_rest_route('ap/v1','/search', [
            'methods' => 'GET',
            'callback' => [$this,'search'],
            'permission_callback' => '__return_true'
        ]);
        register_rest_route('ap/v1','/matching', [
            'methods' => 'GET',
            'callback' => [$this,'matching'],
            'permission_callback' => '__return_true'
        ]);
        register_rest_route('ap/v1','/request', [
            'methods' => 'POST',
            'callback' => [$this,'create_request'],
            'permission_callback' => '__return_true'
        ]);
    }

    public function search(\WP_REST_Request $req){
        // TODO: Build WC product query based on taxonomy/attributes and level
        return new \WP_REST_Response(['items'=>[], 'page'=>1, 'per_page'=>24, 'total'=>0]);
    }

    public function matching(\WP_REST_Request $req){
        // TODO: Return closures that match pa_neck_finish of given product
        return new \WP_REST_Response(['items'=>[]]);
    }

    public function create_request(\WP_REST_Request $req){
        $data = $req->get_json_params();
        // TODO: Validate inputs, MOQ logic, save CPT + custom rows, email notifications, sequence for quotes
        return new \WP_REST_Response(['status'=>'ok','request_id'=>0,'quote_number'=>null]);
    }
}