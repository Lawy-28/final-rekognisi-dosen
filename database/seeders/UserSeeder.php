<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        $users = [
            [
                'id' => 2,
                'email' => 'admin@gmail.com',
                'role' => 'admin',
                'can_access_super_admin' => true,
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 3,
                'email' => 'andreas.febrian@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 4,
                'email' => 'herika.hayurani@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 5,
                'email' => 'mubarik.ahmad@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 6,
                'email' => 'elan.suherlan@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 7,
                'email' => 'chandra.prasetyo@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 8,
                'email' => 'ummi.azizah@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 9,
                'email' => 'ahmad.sabiq@yarsi.ac.id',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 80,
                'email' => 'enggar@gmail.com',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 99,
                'email' => 'haikal@gmail.com',
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ];

        $passwords = config('seeders.passwords', []);

        $missing = [];
        foreach ($users as $user) {
            $email = $user['email'];
            $pwd = $passwords[$email] ?? null;
            if ($pwd === null || $pwd === '') {
                $missing[] = $email;
            }
        }

        if (!empty($missing)) {
            throw new \RuntimeException(
                'Gagal menjalankan UserSeeder: Variabel environment password untuk akun berikut belum disetel atau kosong: ' . implode(', ', $missing) . '. Pastikan variabel SEEDER_* telah dikonfigurasi di file environment.'
            );
        }

        foreach ($users as &$user) {
            $user['password'] = Hash::make($passwords[$user['email']]);
        }
        unset($user);

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['id' => $user['id']],
                $user
            );
        }
    }
}
