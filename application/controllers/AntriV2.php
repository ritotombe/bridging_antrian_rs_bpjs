<?php
defined('BASEPATH') or exit('No direct script access allowed');
require APPPATH . 'third_party/REST_Controller.php';
require APPPATH . 'third_party/Format.php';



date_default_timezone_set("Asia/Makassar");

use Restserver\Libraries\REST_Controller;
 
include 'Referensi.php';

class AntriV2 extends REST_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper(['jwt', 'authorization']);
        $this->load->model('antrian');
        $this->load->database();
    }

    private function gagal($pesan = 'Gagal, anda tidak memiliki akses atau layanan tidak tersedia.', $status)
    {
        $response = array(
            'metadata' => array(
                'message' => $pesan,
                'code' => $status
            )
        );
        $this->response($response, $status);
    }

    /* cek jumlah isi hasil query database */
    private function check($data)
    {
        $obj = new stdClass;
        if (count($data) == 0) {
            $obj->status = false;
            $obj->message = "Data tidak tersedia!";
        } else {
            $obj->status = true;
        }
        return $obj;
    }

    private function tomiliseconds($tanggal)
    {
        date_default_timezone_set('Asia/Makassar');
        return strtotime($tanggal) * 1000;
    }

    /* get token */
    public function auth_post()
    {
        // Get all the headers
        $headers = $this->input->request_headers();
        // Extract the token
        $user = $this->post('x-username');
        $pass = $this->post('x-password');

        // Check if valid user
        $hasil_cek = $this->antrian->auth($user, $pass);
        $hasil = $this->check($hasil_cek);
        if ($hasil->status) {
            // Create a token from the user data and send it as reponse
            $isitoken = array(
                'isi_token' => array(
                    'user' => $user,
                    'pass' => $pass,
                    'tipe' => 'Antrian mobile JKN BPJS Kesehatan'
                )
            );
            $token = AUTHORIZATION::generateToken($isitoken);
            // Prepare the response
            $status = parent::HTTP_OK;
            $response = array(
                'response' => array(
                    'token' => $token
                ),
                'metadata' => array(
                    'message' => 'ok',
                    'code' => $status
                )
            );
            $this->response($response, $status);
        } else {
            $this->gagal();
        }
    }

    /* get no antrean */
    public function ambil_antrean_post()
    {
        // Get all the headers
        $headers = $this->input->request_headers();
        // Extract the token
        $header_token = $headers['x-token'];
        $user = $headers['x-username'];
        /* parameter dikirim post */
        $nomorkartu = $this->post('nomorkartu');
        $nik = $this->post('nik');
        $notelp = $this->post('nohp');
        $tanggalperiksa = $this->post('tanggalperiksa');
        $kodepoli = strtoupper($this->post('kodepoli'));
        $nomorreferensi = $this->post('nomorreferensi');
        #$jenisreferensi = $this->post('jenisreferensi');
        #$jenisrequest = $this->post('jenisrequest');
        #$polieksekutif = $this->post('polieksekutif');
        $jeniskunjungan = $this->post('jeniskunjungan');
        $kodedokter = $this->post('kodedokter');
        $jampraktek = $this->post('jampraktek');
        $norm = $this->post('norm'); 



        // Use try-catch
        // JWT library throws exception if the token is not valid
        try {
            // Validate the token
            // Successfull validation will return the decoded user data else returns false
            $token = AUTHORIZATION::validateToken($header_token);
            if ($token === false) {
                $this->gagal($status = 201);
                exit();
            } else {
                /* kalau token valid lanjut disini */

                if(strlen($nomorkartu)!=13){
                    $this->gagal('Gagal, Nomor Kartu tidak boleh kurang atau lebih dari 13 digit', 201);
                    exit();
                }

                if(strlen($nik)!=16){
                    $this->gagal('Gagal, NIK tidak boleh kurang atau lebih dari 16 digit', 201);
                    exit();
                }

                if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalperiksa)) {
                    $this->gagal('Gagal, Format tanggal salah atau kosong. Gunakan format YYYY-MM-DD', 201);
                    exit();
                }

                if ( date("Y-m-d") > $tanggalperiksa) {
                    $this->gagal('Gagal, Tanggal periksa harus minimum hari ini.', 201);
                    exit();
                }

                // if($nomorreferensi && $nomorreferensi!=""){
                //     $rujukan_puskesmas= "20".$nomorreferensi[10].$nomorreferensi[11]."-".$nomorreferensi[8].$nomorreferensi[9]."-".$nomorreferensi[8].$nomorreferensi[9];
                if (((strtotime($tanggalperiksa) - time())/(60*60*24))>14) {
                    $this->gagal('Gagal, pengambilan rujukan minimum hari ini selama 14 hari kedepan', 201);
                    exit();
                }
                // }
                

                if ($jenisreferensi!=1 && $jenisreferensi!=2) {
                    $this->gagal('Gagal, Jenis referensi salah.', 201);
                    exit();
                }

                if ($jenisrequest!=1 && $jenisrequest!=2) {
                    $this->gagal('Gagal, Jenis request salah.', 201);
                    exit();
                }

                $poli = $this->antrian->get_poli($kodepoli);
                $cekpoli = $this->check($poli);
                if ($cekpoli->status === false) {
                    $this->gagal('Gagal, Poli tidak tersedia.', 201);
                    exit();
                }

                $jadwal = $this->antrian->get_jadwal($poli[0]->id_poliklinik, date("D",strtotime($tanggalperiksa)));
                $cekjadwal = $this->check($jadwal);
                if ($cekjadwal->status === false) {
                    $this->gagal('Gagal, Jadwal poli tidak tersedia.', 201);
                    exit();
                }

                /* cek apakah peserta sudah terdaftar sebelumnya */
                if($nomorreferensi && $nomorreferensi!=""){
                    $noantrian = $this->antrian->cek_terdaftar_ref($nomorkartu, $nik, $poli[0]->id_poliklinik, $nomorreferensi);
                    $ceknoantrian = $this->check($noantrian);
                    if ($ceknoantrian->status === true) {
                        $this->gagal('Gagal, Nomor referensi anda sudah terdaftar antrian.', 201);
                        exit();
                    }
                }

                //Queue status in database is 100 or 99
                $noantrian = $this->antrian->cek_terdaftar($nomorkartu, $nik, $poli[0]->id_poliklinik, $tanggalperiksa);
                $ceknoantrian = $this->check($noantrian);
                if ($ceknoantrian->status === true) {
                    $this->gagal('Nomor antrean hanya dapat diambil 1 kali pada tanggal yang sama di poliklinik yang sama.', 201);
                    exit();
                }

                //TODO: Jadwal Poli tutup pada hari yang dipilih contoh hari raya (Cek dari HFIS)
                // {
                //     "metadata": {
                //         "message": "Pendaftaran ke Poli Ini Sedang Tutup",
                //         "code": 201 
                //     }
                // }

                //TODO: Jadwal dokter belum tersedia (Cek dari HFIS)
                // {
                //     "metadata": {
                //         "message": "Jadwal Dokter BUDI MARYANTO, DR. SPOG Tersebut Belum Tersedia, Silahkan Reschedule Tanggal dan Jam Praktek Lainnya",
                //         "code": 201
                //     }
                // }
                
                //TODO: Jadwal poli sudah tutup di hari yang sama
                // {
                //     "metadata": {
                //         "message": “Pendaftaran Ke Poli (nama poli) Sudah Tutup Jam  12.00”,
                //         "code": 201
                //     }
                // }

                
                $pasien = $this->antrian->cek_pasien($norm);
                $cekpasien = $this->check($pasien);
                if ($cekpasien->status== false){
                    $this->gagal('Data pasien ini tidak ditemukan, silahkan Melakukan Registrasi Pasien Baru.', 202);
                    exit();
                }

                $terakhir = $this->antrian->get_antrian_terakhir($poli[0]->id_poliklinik, $tanggalperiksa);
                $cek_antrianterakhir = $this->check($terakhir);
                if ($cek_antrianterakhir->status === false) {
                    $angkaantrian = 1;
                } else {
                    $angkaantrian = explode("-", $terakhir[0]->no_antrian);
                    $angkaantrian = intval($angkaantrian[1] + 1);
                }
                $nomorantrean = $poli[0]->BPJS_kode_poli."-". $angkaantrian;

                $estimasi = $this->antrian->get_estimasi($poli[0]->id_poliklinik, $tanggalperiksa, $jadwal[0]->jam_mulai);

                $kodebooking = $this->antrian->input($nomorantrean, $nomorkartu, $nik, $notelp, $tanggalperiksa, $poli[0]->id_poliklinik, $nomorreferensi, $jenisreferensi, $jenisrequest, $polieksekutif, $jadwal[0]->id_jadwal);

                $status = parent::HTTP_OK;
                $response = array(
                    'response' => array(
                        'nomorantrean' => $nomorantrean,
                        'angkaantrean' => $angkaantrian,
                        'kodebooking' => $kodebooking,
                        'jenisantrean' => $jenisrequest,
                        'estimasidilayani' => $estimasi,
                        'namapoli' => $poli[0]->nama_poliklinik,
                        'norm' => $norm,
                        'sisakuotajkn' => 100 - $angkaantrian,
                        'sisakuotanonjkn' => 100,
                        'kuotajkn' => 100,
                        'kuotanonjkn' => 100,
                        'keterangan' => 'Harap datang 60 menit lebih awal guna pencatatan administrasi',
                        //TODO
                        'namadokter' => 'Harap datang 60 menit lebih awal guna pencatatan administrasi'

                    ),
                    'metadata' => array(
                        'message' => 'Ok',
                        'code' => $status
                    )
                );
                $this->response($response, $status);
            }
        } catch (Exception $e) {
            // Token is invalid
            // Send the unathorized access message
            $this->gagal($status = 201);
        }
    }


    /* get no antrean */
    public function status_antrean()
    {
        // Get all the headers
        $headers = $this->input->request_headers();

        // Extract the token
        $header_token = $headers['x-token'];
        $user = $headers['x-username'];

        /* parameter dikirim post */
        $kodepoli = $this->post('kodepoli');
        $kodedokted = $this->post('kodedokter');
        $tanggalperiksa = $this->post('tanggalperiksa');
        $jampraktek = $this->post('jampraktek');

        // Use try-catch
        // JWT library throws exception if the token is not valid
        try {
            // Validate the token
            // Successfull validation will return the decoded user data else returns false
            $token = AUTHORIZATION::validateToken($header_token);
            if ($token === false) {
                $this->gagal($status = 201);
                exit();
            } else {
                /* kalau token valid lanjut disini */

                if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalperiksa)) {
                    $this->gagal('Format Tanggal Tidak Sesuai, format yang benar adalah yyyy-mm-dd', 201);
                    exit();
                }

                if ( date("Y-m-d") > $tanggalperiksa) {
                    $this->gagal('Tanggal periksa harus minimum hari ini.', 201);
                    exit();
                }

                // if($nomorreferensi && $nomorreferensi!=""){
                //     $rujukan_puskesmas= "20".$nomorreferensi[10].$nomorreferensi[11]."-".$nomorreferensi[8].$nomorreferensi[9]."-".$nomorreferensi[8].$nomorreferensi[9];
                if (((strtotime($tanggalperiksa) - time())/(60*60*24))>14) {
                    $this->gagal('Pengambilan rujukan minimum hari ini selama 14 hari kedepan', 201);
                    exit();
                }
                // }

                $poli = $this->antrian->get_poli($kodepoli);
                $cekpoli = $this->check($poli);
                if ($cekpoli->status === false) {
                    $this->gagal('Poli tidak ada.', 201);
                    exit();
                }

                $terakhir = $this->antrian->get_antrian_terakhir($poli[0]->id_poliklinik, $tanggalperiksa);
                $cek_antrianterakhir = $this->check($terakhir);
                if ($cek_antrianterakhir->status === false) {
                    $angkaantrian = 1;
                } else {
                    $angkaantrian = explode("-", $terakhir[0]->no_antrian);
                    $angkaantrian = intval($angkaantrian[1]);
                }
                $nomorantrean = $poli[0]->BPJS_kode_poli."-". $angkaantrian;

                $belum_dilayani = $this->antrian->get_dilayani($poli[0]->id_poliklinik, $tanggalperiksa, '3');
                $cek_belum_dilayani = $this->check($belum_dilayani);
                if ($cek_belum_dilayani->status === false) {
                    $belum_dilayani = '0';
                } else {
                    $belum_dilayani = $belum_dilayani[0]->jml;
                }

                $sudah_dilayani = $this->antrian->get_dilayani($poli[0]->id_poliklinik, $tanggalperiksa, '4');
                $cek_sudah_dilayani = $this->check($sudah_dilayani);
                if ($cek_sudah_dilayani->status === false) {
                    $sudah_dilayani = '0';
                } else {
                    $sudah_dilayani = $sudah_dilayani[0]->jml;
                }

                $status = parent::HTTP_OK;
                $response = array(
                    'response' => array(
                        'namapoli' => $poli[0]->nama_poliklinik,

                        //TODO
                        'namadokter' => $belum_dilayani,
                    
                        'totalantrean' => int($sudah_dilayani) + int($belum_dilayani),
                        'sisaantrean' => $belum_dilayani,    
                        'antreanpanggil' => $nomorantrean,
                        'sisakuotajkn' => 100 - $angkaantrian,
                        'sisakuotanonjkn' => 100,
                        'kuotajkn' => 100,
                        'kuotanonjkn' => 100,
                        'keterangan' => ''

                    ),
                    'metadata' => array(
                        'message' => 'Ok',
                        'code' => $status
                    )
                );
                $this->response($response, $status);
            }
        } catch (Exception $e) {
            // Token is invalid
            // Send the unathorized access message
            $this->gagal($status = 201);
        }
    }

    /* get rekap antrian */
    public function rekap_post()
    {
        // Get all the headers
        $headers = $this->input->request_headers();
        // Extract the token
        $header_token = $headers['x-token'];
        /* parameter dikirim post */
        $tanggalperiksa = $this->post('tanggalperiksa');
        $kodepoli = $this->post('kodepoli');
        $polieksekutif = $this->post('polieksekutif');

        // Use try-catch
        // JWT library throws exception if the token is not valid
        try {
            // Validate the token
            // Successfull validation will return the decoded user data else returns false
            $token = AUTHORIZATION::validateToken($header_token);
            if ($token === false) {
                $this->gagal();
                exit();
            } else {
                /* kalau token valid lanjut disini */

                if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalperiksa)) {
                    $this->gagal('Gagal, Format tanggal salah atau kosong. Gunakan format YYYY-MM-DD');
                    exit();
                }

                $poli = $this->antrian->get_poli($kodepoli);
                $cekpoli = $this->check($poli);
                if ($cekpoli->status === false) {
                    $this->gagal('Gagal, Poli tidak tersedia.');
                    exit();
                }

                $belum_dilayani = $this->antrian->get_dilayani($poli[0]->id_poliklinik, $tanggalperiksa);
                $cek_belum_dilayani = $this->check($belum_dilayani);
                if ($cek_belum_dilayani->status === false) {
                    $belum_dilayani = '0';
                } else {
                    $belum_dilayani = $belum_dilayani[0]->jml;
                }

                $sudah_dilayani = $this->antrian->get_dilayani($poli[0]->id_poliklinik, $tanggalperiksa, '3');
                $cek_sudah_dilayani = $this->check($sudah_dilayani);
                if ($cek_sudah_dilayani->status === false) {
                    $sudah_dilayani = '0';
                } else {
                    $sudah_dilayani = $sudah_dilayani[0]->jml;
                }

                $lastupdate = $this->antrian->get_estimasi($poli[0]->id_poliklinik, date('Y-m-d'));

                $status = parent::HTTP_OK;
                $response = array(
                    'response' => array(
                        'namapoli' => $poli[0]->nama_poliklinik,
                        'totalantrean' => $belum_dilayani,
                        'jumlahterlayani' => $sudah_dilayani,
                        'lastupdate' => $lastupdate,
                        'namadokter' => ''
                    ),
                    'metadata' => array(
                        'message' => 'ok',
                        'code' => $status
                    )
                );
                $this->response($response, $status);
            }
        } catch (Exception $e) {
            // Token is invalid
            // Send the unathorized access message
            $this->gagal();
        }
    }

    /* get list kode booking by noka */
    public function operasi_post()
    {
        // Get all the headers
        $headers = $this->input->request_headers();
        // Extract the token
        $header_token = $headers['x-token'];
        /* parameter dikirim post */
        $nopeserta = $this->post('nopeserta');

        // Use try-catch
        // JWT library throws exception if the token is not valid
        try {
            // Validate the token
            // Successfull validation will return the decoded user data else returns false
            $token = AUTHORIZATION::validateToken($header_token);
            if ($token === false) {
                $this->gagal();
                exit();
            } else {
                /* kalau token valid lanjut disini */

                if(strlen($nopeserta)!=13){
                    $this->gagal('Gagal, Nomor Kartu tidak boleh kurang/lebih dari 13 digit');
                    exit();
                }

                $operasi = $this->antrian->get_kodebooking_op($nopeserta);
                $cekop = $this->check($operasi);
                if ($cekop->status === false) {
                    $this->gagal('Gagal, Anda belum memiliki jadwal operasi.');
                    exit();
                }

                for ($i = 0; $i < count($operasi); $i++) {
                    $hasil[$i] = array(
                        'kodebooking' => $operasi[$i]->kodebooking,
                        'tanggaloperasi' => $operasi[$i]->tanggaloperasi,
                        'jenistindakan' => $operasi[$i]->jenistindakan,
                        'kodepoli' => $operasi[$i]->kodepoli,
                        'namapoli' => $operasi[$i]->nama_poliklinik,
                        'terlaksana' => $operasi[$i]->terlaksana
                    );
                }

                $status = parent::HTTP_OK;
                $response = array(
                    'response' => array(
                        'list' => $hasil
                    ),
                    'metadata' => array(
                        'message' => 'ok',
                        'code' => $status
                    )
                );
                $this->response($response, $status);
            }
        } catch (Exception $e) {
            // Token is invalid
            // Send the unathorized access message
            $this->gagal();
        }
    }

    /* get jadwal operasi by tanggal */
    public function jadwaloperasi_post()
    {
        // Get all the headers
        $headers = $this->input->request_headers();
        // Extract the token
        $header_token = $headers['x-token'];
        /* parameter dikirim post */
        $tanggalawal = $this->post('tanggalawal');
        $tanggalakhir = $this->post('tanggalakhir');

        // Use try-catch
        // JWT library throws exception if the token is not valid
        try {
            // Validate the token
            // Successfull validation will return the decoded user data else returns false
            $token = AUTHORIZATION::validateToken($header_token);
            if ($token === false) {
                $this->gagal();
                exit();
            } else {
                /* kalau token valid lanjut disini */

                if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalawal)) {
                    $this->gagal('Gagal, Format tanggal awal salah atau kosong. Gunakan format YYYY-MM-DD');
                    exit();
                }

                if (!preg_match("/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/",$tanggalakhir)) {
                    $this->gagal('Gagal, Format tanggal akhir salah atau kosong. Gunakan format YYYY-MM-DD');
                    exit();
                }
                
                if (((strtotime($tanggalawal) - strtotime($tanggalakhir))/(60*60*24))>0) {
                    $this->gagal('Gagal, Tanggal awal lebih besar dari tanggal akhir');
                    exit();
                }

                $operasi = $this->antrian->get_list_op($tanggalawal, $tanggalakhir);
                $cekop = $this->check($operasi);
                if ($cekop->status === false) {
                    $this->gagal('Gagal, Belum ada jadwal operasi pada tanggal tersebut.');
                    exit();
                }

                for ($i = 0; $i < count($operasi); $i++) {
                    $hasil[$i] = array(
                        'kodebooking' => $operasi[$i]->kodebooking,
                        'tanggaloperasi' => $operasi[$i]->tanggaloperasi,
                        'jenistindakan' => $operasi[$i]->jenistindakan,
                        'kodepoli' => $operasi[$i]->kodepoli,
                        'namapoli' => $operasi[$i]->nama_poliklinik,
                        'terlaksana' => $operasi[$i]->terlaksana,
                        'nopeserta' => $operasi[$i]->nopeserta,
                        'lastupdate' => $this->tomiliseconds($operasi[$i]->lastupdate)
                    );
                }

                $status = parent::HTTP_OK;
                $response = array(
                    'response' => array(
                        'list' => $hasil
                    ),
                    'metadata' => array(
                        'message' => 'ok',
                        'code' => $status
                    )
                );
                $this->response($response, $status);
            }
        } catch (Exception $e) {
            // Token is invalid
            // Send the unathorized access message
            $this->gagal();
        }
    }

    public function test_bpjs_get(){
        $config = array(
            "cons_id" => $this->config->item('cons_id'),
            "secret_key" => $this->config->item('secret_key'),
            "user_key" => $this->config->item('user_key'),
            "base_url" => $this->config->item('base_url'),
            "kode_ppk" => $this->config->item('kode_ppk'),
            "nama_ppk" => $this->config->item('nama_ppk'),
            "service_name" => $this->config->item('service_name')
        );
        $ref = Referensi::getInstance($config);

        print_r($ref->get_dokter()->response);
    }
}


/* End of file Antri.php */
