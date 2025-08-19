<?php
class AP_Emails {
    public function init(){ /* hook email triggers in AP_REST after create_request */ }
    public static function send($to,$subject,$body,$headers=['Content-Type: text/html; charset=UTF-8']){
        return wp_mail($to,$subject,$body,$headers);
    }
}