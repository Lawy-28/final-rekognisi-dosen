<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SertifikasiSeeder extends Seeder
{
    public function run()
    {
        $statusList = ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'];

        $sampleSertifikasi = [
            [
                'jenis'   => 'Sertifikasi Pendidik (Serdos)',
                'no_reg'  => 'REG-DIKTI-2022-09881',
                'no_sk'   => 'SK-KEMDIKBUD/0882/2022',
                'tahun'   => 2022,
            ],
            [
                'jenis'   => 'Sertifikasi Kompetensi AI & Data Science',
                'no_reg'  => 'BNSP-DS-7721-2023',
                'no_sk'   => 'SK-BNSP/KOMP/2023/1102',
                'tahun'   => 2023,
            ],
            [
                'jenis'   => 'Sertifikasi Keahlian Cloud Architect',
                'no_reg'  => 'AWS-ARCH-9901-2024',
                'no_sk'   => 'SK-AWS-CERT/2024/0411',
                'tahun'   => 2024,
            ],
            [
                'jenis'   => 'Sertifikasi Profesi Software Engineer',
                'no_reg'  => 'BNSP-SE-5421-2021',
                'no_sk'   => 'SK-LSP-INFOR/2021/889',
                'tahun'   => 2021,
            ],
            [
                'jenis'   => 'Sertifikasi Cybersecurity Specialist',
                'no_reg'  => 'CISCO-SEC-3321-2025',
                'no_sk'   => 'SK-CISCO-ID/2025/0198',
                'tahun'   => 2025,
            ],
        ];

        $dosens = DB::table('dosen')->get();

        if ($dosens->isEmpty()) {
            return;
        }

        foreach ($dosens as $index => $dosen) {
            $item = $sampleSertifikasi[$index % count($sampleSertifikasi)];
            $status = $statusList[$index % count($statusList)];

            DB::table('sertifikasis')->insert([
                'dosen_id'               => $dosen->id,
                'nama_dosen'             => $dosen->nama_lengkap,
                'jenis_sertifikasi'      => $item['jenis'],
                'no_registrasi_pendidik' => $item['no_reg'],
                'no_sk'                  => $item['no_sk'],
                'tahun_sertifikasi'      => $item['tahun'],
                'bukti_sertifikasi'      => null,
                'status'                 => $status,
                'created_at'             => Carbon::now()->subDays($index * 3),
                'updated_at'             => Carbon::now()->subDays($index * 3),
            ]);
        }
    }
}
