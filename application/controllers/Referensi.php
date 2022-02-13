<?php
defined('BASEPATH') or exit('No direct script access allowed');
require FCPATH . 'vendor/autoload.php';

date_default_timezone_set("Asia/Makassar");

use Adhiana46\Bpjs\BpjsService;

class Referensi extends BpjsService
{
    private static $_instance;

    public function __construct($configuration)
    {
        parent::__construct($configuration);
    }

    public static function getInstance($configuration)
    {
        if (isset(self::$_instance))
            return self::$_instance;

        self::$_instance = new Referensi($configuration);

        return self::$_instance;
    }

    public function get_poli()
    {
        $response = $this->get("ref/poli");

        return $response;
    }

}


/* Referensi */
