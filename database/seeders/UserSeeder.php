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
                'email' => 'andreas.febrian@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 4,
                'email' => 'herika.hayurani@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 5,
                'email' => 'mubarik.ahmad@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 6,
                'email' => 'elan.suherlan@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 7,
                'email' => 'chandra.prasetyo@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 8,
                'email' => 'ummi.azizah@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 9,
                'email' => 'ahmad.sabiq@yarsi.ac.id',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 80,
                'email' => 'enggar@gmail.com',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 99,
                'email' => 'haikal@gmail.com',
                'password' => Hash::make('password'),
                'role' => 'dosen',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 101,
                'email' => 'pj@gmail.com',
                'password' => Hash::make('password'),
                'role' => 'penanggung_jawab',
                'auth_provider' => 'local',
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'id' => 102,
                'email' => 'tendik@gmail.com',
                'password' => Hash::make('password'),
                'role' => 'tendik',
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
