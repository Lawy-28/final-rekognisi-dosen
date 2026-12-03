<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run()
    {
        $this->call([
            UserSeeder::class,
            AdminSeeder::class,
            DosenSeeder::class,
            SidebarMenuSeeder::class,
            UiSettingSeeder::class,
            PublikasiFormSeeder::class,
            AllRekognisiFormsSeeder::class,
            PengabdianSeeder::class,
            PublikasiSeeder::class,
            HkiSeeder::class,
            PenelitianSeeder::class,
            RekognisiSeeder::class,
            VisitingLectureSeeder::class,
            RekognisiLainnyaSeeder::class,
            PenghargaanSeeder::class,
            SertifikasiSeeder::class,
            AnggotaProfesiSeeder::class,
        ]);
    }
}
