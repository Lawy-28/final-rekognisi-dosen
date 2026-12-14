<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 10 kategori rekognisi bawaan sistem (tetap memakai implementasi lama).
     *
     * @var array<string, int>
     */
    private const SYSTEM_CATEGORY_ORDER = [
        'rekognisi' => 1,
        'rekognisi_lainnya' => 2,
        'visiting_lectures' => 3,
        'penghargaan' => 4,
        'sertifikasi' => 5,
        'publikasi' => 6,
        'hki' => 7,
        'penelitian' => 8,
        'pengabdian' => 9,
        'anggota_profesi' => 10,
    ];

    public function up(): void
    {
        if (Schema::hasTable('form_definitions')) {
            Schema::table('form_definitions', function (Blueprint $table) {
                if (!Schema::hasColumn('form_definitions', 'is_system')) {
                    $table->boolean('is_system')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('form_definitions', 'icon')) {
                    $table->string('icon', 50)->default('document-badge')->after('is_system');
                }
                if (!Schema::hasColumn('form_definitions', 'accent_color')) {
                    $table->string('accent_color', 20)->default('#006A71')->after('icon');
                }
                if (!Schema::hasColumn('form_definitions', 'display_meta')) {
                    $table->json('display_meta')->nullable()->after('accent_color');
                }
                if (!Schema::hasColumn('form_definitions', 'sort_order')) {
                    $table->unsignedInteger('sort_order')->default(100)->after('display_meta');
                }
                if (!Schema::hasColumn('form_definitions', 'show_in_dropdown')) {
                    $table->boolean('show_in_dropdown')->default(true)->after('sort_order');
                }
                if (!Schema::hasColumn('form_definitions', 'schema_version')) {
                    $table->unsignedInteger('schema_version')->default(1)->after('show_in_dropdown');
                }
                if (!Schema::hasColumn('form_definitions', 'archived_at')) {
                    $table->timestamp('archived_at')->nullable()->after('schema_version');
                }
            });

            if (!Schema::hasIndex('form_definitions', 'form_defs_sys_active_arch_order_idx')) {
                Schema::table('form_definitions', function (Blueprint $table) {
                    $table->index(
                        ['is_system', 'is_active', 'archived_at', 'sort_order'],
                        'form_defs_sys_active_arch_order_idx'
                    );
                });
            }

            // Backfill non-destruktif untuk 10 kategori bawaan tanpa menimpa konfigurasi Super Admin
            foreach (self::SYSTEM_CATEGORY_ORDER as $slug => $order) {
                DB::table('form_definitions')
                    ->where('slug', $slug)
                    ->update([
                        'is_system' => true,
                        'sort_order' => $order,
                    ]);
            }
        }

        if (Schema::hasTable('form_fields')) {
            Schema::table('form_fields', function (Blueprint $table) {
                if (!Schema::hasColumn('form_fields', 'show_in_table')) {
                    $table->boolean('show_in_table')->default(false)->after('is_active');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('form_fields') && Schema::hasColumn('form_fields', 'show_in_table')) {
            Schema::table('form_fields', function (Blueprint $table) {
                $table->dropColumn('show_in_table');
            });
        }

        if (Schema::hasTable('form_definitions')) {
            if (Schema::hasIndex('form_definitions', 'form_defs_sys_active_arch_order_idx')) {
                Schema::table('form_definitions', function (Blueprint $table) {
                    $table->dropIndex('form_defs_sys_active_arch_order_idx');
                });
            }

            $columnsToDrop = array_values(array_filter([
                'archived_at',
                'schema_version',
                'show_in_dropdown',
                'sort_order',
                'display_meta',
                'accent_color',
                'icon',
                'is_system',
            ], fn (string $col) => Schema::hasColumn('form_definitions', $col)));

            if (!empty($columnsToDrop)) {
                Schema::table('form_definitions', function (Blueprint $table) use ($columnsToDrop) {
                    $table->dropColumn($columnsToDrop);
                });
            }
        }
    }
};
