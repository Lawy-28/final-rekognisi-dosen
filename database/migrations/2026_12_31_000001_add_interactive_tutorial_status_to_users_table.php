<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'interactive_tutorial_status')) {
                $table->string('interactive_tutorial_status', 20)
                    ->nullable()
                    ->default(null)
                    ->after('auth_provider');
            }

            if (!Schema::hasColumn('users', 'interactive_tutorial_completed_at')) {
                $table->timestamp('interactive_tutorial_completed_at')
                    ->nullable()
                    ->default(null)
                    ->after('interactive_tutorial_status');
            }
        });

        // Tandai seluruh akun yang sudah ada sebelum migrasi agar tidak tiba-tiba
        // mendapatkan auto-start tutorial pada login berikutnya.
        $now = now()->toDateTimeString();
        DB::table('users')
            ->whereNull('interactive_tutorial_status')
            ->update([
                'interactive_tutorial_status' => 'completed',
                'interactive_tutorial_completed_at' => DB::raw("COALESCE(updated_at, created_at, '{$now}')"),
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $columnsToDrop = [];
        if (Schema::hasColumn('users', 'interactive_tutorial_completed_at')) {
            $columnsToDrop[] = 'interactive_tutorial_completed_at';
        }
        if (Schema::hasColumn('users', 'interactive_tutorial_status')) {
            $columnsToDrop[] = 'interactive_tutorial_status';
        }

        if (!empty($columnsToDrop)) {
            Schema::table('users', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
