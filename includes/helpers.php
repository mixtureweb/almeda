<?php
class AP_Helpers {
    public static function parse_estimate($raw){
        $clean = preg_replace('/[^0-9]/','', (string)$raw);
        if ($clean === '') return [ 'raw'=>$raw, 'num'=>null ];
        return [ 'raw'=>$raw, 'num'=>intval($clean) ];
    }
}