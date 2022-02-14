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

        return $response->response;
    }

    public function get_dokter()
    {
        $response = $this->get("ref/dokter");

        return $response->response;
    }

    public function get_jadwal_dokter($kodepoli, $tanggal)
    {
        $response = $this->get("jadwaldokter/kodepoli/$kodepoli/tanggal/$tanggal");

        return $response->response;
    }

    public function update_jadwal_dokter($load){}

    public function tambah_antrean($load){}

    public function update_waktu_antrean($load){}

    public function update_waktu_antrean($load){}

    public function batal_antrean($load){}

    public function list_waktu_task_id($load){}

    public function dashboard_per_tanggal($load){}

    public function dashboard_per_bulan($load){}

}


/* Referensi */
