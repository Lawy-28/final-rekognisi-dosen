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
                'password' => Hash::make('password'),
                'role' => 'admin',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 3,
                'email' => 'andreas.febrian@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 4,
                'email' => 'herika.hayurani@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 5,
                'email' => 'mubarik.ahmad@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 6,
                'email' => 'elan.suherlan@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 7,
                'email' => 'chandra.prasetyo@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 8,
                'email' => 'ummi.azizah@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 9,
                'email' => 'ahmad.sabiq@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 80,
                'email' => 'enggar@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 99,
                'email' => 'haikal@example.test',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ];

        foreach ($users as $user) {
            DB::table('users')->updateOrInsert(
                ['id' => $user['id']],
                $user
            );
        }
    }
}
