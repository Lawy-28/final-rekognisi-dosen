<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('publikasi', 'link_publikasi')) {
            Schema::table('publikasi', function (Blueprint $table) {
                $table->string('link_publikasi', 500)->nullable()->after('penerbit');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('publikasi', 'link_publikasi')) {
            Schema::table('publikasi', function (Blueprint $table) {
                $table->dropColumn('link_publikasi');
            });
        }
    }
};
