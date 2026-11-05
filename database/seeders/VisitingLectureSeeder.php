<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VisitingLectureSeeder extends Seeder
{
    public function run()
    {
        $statusList = ['Draft', 'Diajukan', 'Disetujui', 'Ditolak'];
        $tingkatList = ['Internasional', 'Nasional', 'Lokal'];

        $sampleKegiatan = [
            [
                'judul' => 'Kuliah Tamu: Arsitektur Cloud Computing dan Big Data',
                'institusi' => 'Institut Teknologi Bandung',
                'topik' => 'Pembahasan arsitektur cloud modern, containerization, dan skalabilitas microservices.',
                'tingkat' => 'Nasional',
            ],
            [
                'judul' => 'Visiting Professor on Artificial Intelligence in Healthcare',
                'institusi' => 'National University of Singapore',
                'topik' => 'Penerapan model deep learning dalam diagnosis citra radiologi secara real-time.',
                'tingkat' => 'Internasional',
            ],
            [
                'judul' => 'Guest Lecture: Modern Cybersecurity and Threat Modeling',
                'institusi' => 'Universitas Indonesia',
                'topik' => 'Strategi mitigasi insiden siber dan penerapan prinsip Zero Trust Architecture.',
                'tingkat' => 'Nasional',
            ],
            [
                'judul' => 'Kuliah Pakar: Implementasi Machine Learning pada Industri FinTech',
                'institusi' => 'Universitas Gadjah Mada',
                'topik' => 'Automasi deteksi fraud transaksi perbankan berbasis ensemble gradient boosting.',
                'tingkat' => 'Nasional',
            ],
            [
                'judul' => 'Visiting Lecturer: Software Engineering Best Practices and Clean Architecture',
                'institusi' => 'Universitas Malaya',
                'topik' => 'Prinsip domain-driven design, continuous delivery, dan maintainability kode skala besar.',
                'tingkat' => 'Internasional',
            ],
            [
                'judul' => 'Kuliah Tamu: Internet of Things untuk Smart Agriculture',
                'institusi' => 'Universitas Diponegoro',
                'topik' => 'Integrasi sensor nirkabel IoT dan analisis data telemetri pertanian presisi.',
                'tingkat' => 'Lokal',
            ],
        ];

        $dosenList = DB::table('dosen')->get();
        if ($dosenList->isEmpty()) {
            return;
        }

        foreach ($sampleKegiatan as $i => $item) {
            $dosen = $dosenList->random();
            $status = $statusList[array_rand($statusList)];
            $tahun = rand(2021, 2026);
            $now = Carbon::now();

            $vlId = DB::table('visiting_lectures')->insertGetId([
                'dosen_id'          => $dosen->id,
                'nama_dosen'        => $dosen->nama_lengkap,
                'judul_kegiatan'    => $item['judul'],
                'institusi_tujuan'  => $item['institusi'],
                'tingkat_rekognisi' => $item['tingkat'],
                'topik'             => $item['topik'],
                'tahun_kegiatan'    => $tahun,
                'status'            => $status,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);

            // Sinkronkan ke tabel utama rekognisi
            DB::table('rekognisi')->insert([
                'dosen_id'         => $dosen->id,
                'nama_dosen'       => $dosen->nama_lengkap,
                'kategori'         => 'Visiting Lecture',
                'bentuk_rekognisi' => $item['judul'],
                'tahun'            => $tahun,
                'penyelenggara'    => $item['institusi'],
                'tingkat'          => $item['tingkat'],
                'status'           => $status,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }
    }
}

