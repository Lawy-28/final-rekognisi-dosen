<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'can_access_super_admin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('can_access_super_admin')->default(false)->after('role');
            });
        }

        // Berikan hak akses Super Admin hanya untuk 1 akun Admin khusus: ID 2 (admin@gmail.com)
        DB::table('users')
            ->where('id', 2)
            ->where('email', 'admin@gmail.com')
            ->where('role', 'admin')
            ->update(['can_access_super_admin' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'can_access_super_admin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('can_access_super_admin');
            });
        }
    }
};
