<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AnggotaProfesiSeeder extends Seeder
{
    public function run()
    {
        DB::table('anggota_profesis')->delete();
        DB::table('rekognisi')->where('kategori', 'Anggota Profesi')->delete();

        $statusList = ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'];

        $sampleOrganisasi = [
            [
                'nama'     => 'APTIKOM (Asosiasi Pendidikan Tinggi Informatika dan Komputer)',
                'jenis'    => 'Nasional',
                'peran'    => 'Anggota Bidang Kurikulum',
                'periode'  => '2022 - 2026',
                'instansi' => 'APTIKOM Pusat',
            ],
            [
                'nama'     => 'IEEE (Institute of Electrical and Electronics Engineers)',
                'jenis'    => 'Internasional',
                'peran'    => 'Professional Member',
                'periode'  => '2023 - 2025',
                'instansi' => 'IEEE Indonesia Section',
            ],
            [
                'nama'     => 'IPKIN (Ikatan Profesi Komputer dan Informatika Indonesia)',
                'jenis'    => 'Nasional',
                'peran'    => 'Pengurus Wilayah DKI Jakarta',
                'periode'  => '2021 - 2025',
                'instansi' => 'IPKIN Pusat',
            ],
            [
                'nama'     => 'IAENG (International Association of Engineers)',
                'jenis'    => 'Internasional',
                'peran'    => 'Member of IAENG Society of Computer Science',
                'periode'  => '2024 - 2027',
                'instansi' => 'IAENG Secretariat',
            ],
            [
                'nama'     => 'IndoCEISS (Indonesian Computer, Electronics and Instrumentation Support Society)',
                'jenis'    => 'Nasional',
                'peran'    => 'Anggota Divisi Riset',
                'periode'  => '2023 - 2026',
                'instansi' => 'IndoCEISS Indonesia',
            ],
        ];

        $dosens = DB::table('dosen')->get();

        if ($dosens->isEmpty()) {
            return;
        }

        foreach ($dosens as $index => $dosen) {
            $item = $sampleOrganisasi[$index % count($sampleOrganisasi)];
            $status = $statusList[$index % count($statusList)];

            $id = DB::table('anggota_profesis')->insertGetId([
                'dosen_id'            => $dosen->id,
                'nama_dosen'          => $dosen->nama_lengkap,
                'nama_organisasi'     => $item['nama'],
                'jenis_organisasi'    => $item['jenis'],
                'peran_jabatan'       => $item['peran'],
                'periode_keanggotaan' => $item['periode'],
                'instansi_profesi'    => $item['instansi'],
                'status'              => $status,
                'created_at'          => Carbon::now()->subDays($index * 3),
                'updated_at'          => Carbon::now()->subDays($index * 3),
            ]);

            // Ekstrak tahun
            $tahun = 2024;
            if (preg_match('/(\d{4})/', $item['periode'], $m)) {
                $tahun = (int) $m[1];
            }

            // Sinkronisasi ke rekognisi
            DB::table('rekognisi')->insert([
                'dosen_id'         => $dosen->id,
                'nama_dosen'       => $dosen->nama_lengkap,
                'bentuk_rekognisi' => $item['nama'] . ' - ' . $item['peran'],
                'tahun'            => $tahun,
                'tingkat'          => $item['jenis'],
                'penyelenggara'    => $item['instansi'],
                'status'           => $status,
                'kategori'         => 'Anggota Profesi',
                'created_at'       => Carbon::now()->subDays($index * 3),
                'updated_at'       => Carbon::now()->subDays($index * 3),
            ]);
        }
    }
}
