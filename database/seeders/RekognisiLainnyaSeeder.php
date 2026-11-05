<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RekognisiLainnyaSeeder extends Seeder
{
    public function run()
    {
        $statusList = ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'];
        $tingkatList = ['Internasional', 'Nasional', 'Lokal'];

        $sampleRekognisi = [
            [
                'judul' => 'Keynote Speaker pada Simposium Nasional Sains Data dan Komputasi Cerdas',
                'penyelenggara' => 'APTIKOM Nasional',
                'tingkat' => 'Nasional',
            ],
            [
                'judul' => 'Dewan Juri Olimpiade Sains Nasional Bidang Informatika Komputer',
                'penyelenggara' => 'Kemendikbudristek RI',
                'tingkat' => 'Nasional',
            ],
            [
                'judul' => 'Reviewer Ahli Akreditasi Kurikulum Internasional ASIIN Bidang IT',
                'penyelenggara' => 'ASIIN Accreditation Agency',
                'tingkat' => 'Internasional',
            ],
            [
                'judul' => 'Konsultan Ahli Penyusunan Masterplan Smart City Pemerintahan Daerah',
                'penyelenggara' => 'Dinas Komunikasi dan Informatika',
                'tingkat' => 'Lokal',
            ],
            [
                'judul' => 'Ketua Dewan Editorial Jurnal Terakreditasi SINTA 2',
                'penyelenggara' => 'Kementerian Kominfo & Aptikom',
                'tingkat' => 'Nasional',
            ],
            [
                'judul' => 'Technical Committee Member pada IEEE International Conference',
                'penyelenggara' => 'IEEE Indonesia Section',
                'tingkat' => 'Internasional',
            ],
        ];

        $dosenList = DB::table('dosen')->get();
        if ($dosenList->isEmpty()) {
            return;
        }

        foreach ($sampleRekognisi as $item) {
            $dosen = $dosenList->random();
            $status = $statusList[array_rand($statusList)];
            $tahun = rand(2021, 2026);
            $now = Carbon::now();

            DB::table('rekognisi_lainnyas')->insert([
                'dosen_id'                => $dosenId = $dosen->id,
                'nama_dosen'              => $dosen->nama_lengkap,
                'judul_rekognisi'         => $item['judul'],
                'tahun_rekognisi'         => $tahun,
                'tingkat_rekognisi'       => $item['tingkat'],
                'penyelenggara_rekognisi' => $item['penyelenggara'],
                'status'                  => $status,
                'created_at'              => $now,
                'updated_at'              => $now,
            ]);

            // Sinkronkan ke tabel utama rekognisi
            DB::table('rekognisi')->insert([
                'dosen_id'         => $dosen->id,
                'nama_dosen'       => $dosen->nama_lengkap,
                'kategori'         => 'Rekognisi Lainnya',
                'bentuk_rekognisi' => $item['judul'],
                'tahun'            => $tahun,
                'penyelenggara'    => $item['penyelenggara'],
                'tingkat'          => $item['tingkat'],
                'status'           => $status,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }
}

