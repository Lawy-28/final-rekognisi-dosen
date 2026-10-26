<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RekognisiSeeder extends Seeder
{
    public function run()
    {
        $statusList = ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'];
        $bentukRekognisiList = [
            'Pembicara Seminar',
            'Reviewer Jurnal',
            'Ketua Panitia Workshop',
            'Pemakalah Konferensi',
            'Anggota Tim Pengembang',
            'Pemateri Pelatihan',
            'Juri Kompetisi IT'
        ];
        $penyelenggaraList = [
            'Universitas Indonesia',
            'Kemenristek',
            'IEEE',
            'ACM',
            'Kominfo',
            'APTIKOM'
        ];
        $tingkatList = ['Internasional', 'Nasional', 'Wilayah'];

        $data = [];

        for ($i = 0; $i < 15; $i++) {
            $dosen_id = rand(1, 7); 
            $tahun = rand(2021, 2024);
            $status = $statusList[array_rand($statusList)];
            $bentukRekognisi = $bentukRekognisiList[array_rand($bentukRekognisiList)];
            $penyelenggara = $penyelenggaraList[array_rand($penyelenggaraList)];
            $tingkat = $tingkatList[array_rand($tingkatList)];

            // Ambil nama dosen dari tabel dosen
            $dosen = DB::table('dosen')->where('id', $dosen_id)->first();

            $data[] = [
                'dosen_id' => $dosen_id,
                'nama_dosen' => $dosen->nama_lengkap,
                'bentuk_rekognisi' => $bentukRekognisi,
                'tahun' => $tahun,
                'penyelenggara' => $penyelenggara,
                'tingkat' => $tingkat,
                'status' => $status,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ];
        }

        DB::table('rekognisi')->insert($data);
    }
}
