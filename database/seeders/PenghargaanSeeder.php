<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PenghargaanSeeder extends Seeder
{
    public function run()
    {
        $statusList  = ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'];
        $tingkatList = ['Internasional', 'Nasional', 'Wilayah', 'Lokal'];

        $samplePenghargaan = [
            [
                'nama'     => 'Dosen Berprestasi Bidang Sains dan Teknologi',
                'jenis'    => 'Penghargaan Riset dan Inovasi',
                'instansi' => 'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi',
                'tingkat'  => 'Nasional',
            ],
            [
                'nama'     => 'Best Paper Award on International Conference on Computer Science',
                'jenis'    => 'Publikasi Ilmiah Terbaik',
                'instansi' => 'IEEE Computer Society',
                'tingkat'  => 'Internasional',
            ],
            [
                'nama'     => 'Penghargaan Pengabdian Masyarakat Berdampak Nyata',
                'jenis'    => 'Pengabdian Masyarakat',
                'instansi' => 'Pemerintah Provinsi DKI Jakarta',
                'tingkat'  => 'Wilayah',
            ],
            [
                'nama'     => 'Inovator Teknologi Pembelajaran Digital Terbaik',
                'jenis'    => 'Inovasi Pendidikan',
                'instansi' => 'APTIKOM',
                'tingkat'  => 'Nasional',
            ],
            [
                'nama'     => 'Outstanding Young Scientist Award',
                'jenis'    => 'Pengembangan Ilmu Pengetahuan',
                'instansi' => 'Asian Academy of Sciences',
                'tingkat'  => 'Internasional',
            ],
            [
                'nama'     => 'Dosen Terfavorit Kategori Pengajaran Interaktif',
                'jenis'    => 'Penghargaan Pengajaran',
                'instansi' => 'Fakultas Ilmu Komputer',
                'tingkat'  => 'Lokal',
            ],
        ];

        $dosenList = DB::table('dosen')->get();
        if ($dosenList->isEmpty()) {
            return;
        }

        foreach ($samplePenghargaan as $item) {
            $dosen  = $dosenList->random();
            $status = $statusList[array_rand($statusList)];
            $tahun  = rand(2021, 2026);
            $now    = Carbon::now();

            $phId = DB::table('penghargaans')->insertGetId([
                'dosen_id'            => $dosen->id,
                'nama_dosen'          => $dosen->nama_lengkap,
                'nama_penghargaan'    => $item['nama'],
                'jenis_penghargaan'   => $item['jenis'],
                'instansi_pemberi'    => $item['instansi'],
                'tingkat_penghargaan' => $item['tingkat'],
                'tahun'               => $tahun,
                'status'              => $status,
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);

            // Sinkronkan ke tabel utama rekognisi
            DB::table('rekognisi')->insert([
                'dosen_id'         => $dosen->id,
                'nama_dosen'       => $dosen->nama_lengkap,
                'kategori'         => 'Penghargaan',
                'bentuk_rekognisi' => $item['nama'],
                'tahun'            => $tahun,
                'penyelenggara'    => $item['instansi'],
                'tingkat'          => $item['tingkat'],
                'status'           => $status,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
        }
    }
}
