<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('sidebar_menus')) {
            Schema::create('sidebar_menus', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')
                    ->nullable()
                    ->constrained('sidebar_menus')
                    ->cascadeOnDelete();
                $table->string('slug', 100)->unique();
                $table->string('label', 100);
                $table->string('icon', 50)->default('document-text');
                $table->string('route_name', 120)->nullable();
                $table->string('url', 255)->nullable();
                $table->json('active_patterns')->nullable();
                $table->json('roles')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_system')->default(false);
                $table->timestamps();

                $table->index(['is_active', 'sort_order'], 'sidebar_menus_active_order_idx');
            });
        }

        // Seed 6 menu sistem bawaan secara idempoten agar langsung tersedia setelah migrate
        $now = now();
        $defaults = [
            [
                'slug' => 'dashboard',
                'label' => 'Dashboard',
                'icon' => 'dashboard',
                'route_name' => 'home',
                'url' => '/home',
                'active_patterns' => json_encode(['home']),
                'roles' => null,
                'sort_order' => 1,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'dosen',
                'label' => 'Dosen',
                'icon' => 'users',
                'route_name' => 'kelola.dosen',
                'url' => '/kelola-dosen',
                'active_patterns' => json_encode(['kelola.dosen', 'detail.dosen', 'kelola-dosen*', 'detail-dosen*']),
                'roles' => null,
                'sort_order' => 2,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'rekognisi-dosen',
                'label' => 'Rekognisi Dosen',
                'icon' => 'document-badge',
                'route_name' => 'rekognisi.dosen.hub',
                'url' => '/rekognisi-dosen-hub',
                'active_patterns' => json_encode([
                    'rekognisi.dosen.*',
                    'rekognisi-dosen*',
                    'detail-rekognisi*',
                    'publikasi-dosen*',
                    'detail-publikasi*',
                    'hki-dosen*',
                    'detail-hki*',
                    'penelitian-dosen*',
                    'detail-penelitian*',
                    'pengabdian-dosen*',
                    'detail-pengabdian*',
                    'penghargaan*',
                    'detail-penghargaan*',
                    'sertifikasi*',
                    'detail-sertifikasi*',
                    'anggota-profesi*',
                    'detail-anggota-profesi*',
                    'visiting-lecture*',
                    'detail-visiting-lecture*',
                ]),
                'roles' => null,
                'sort_order' => 3,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'rekognisi-lainnya',
                'label' => 'Rekognisi Lainnya',
                'icon' => 'document-text',
                'route_name' => 'rekognisi-lainnya.index',
                'url' => '/rekognisi-lainnya',
                'active_patterns' => json_encode(['rekognisi-lainnya*', 'detail-rekognisi-lainnya*']),
                'roles' => null,
                'sort_order' => 4,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'sumber-daya',
                'label' => 'Sumber Daya',
                'icon' => 'folder',
                'route_name' => 'sumber.daya',
                'url' => '/sumber-daya',
                'active_patterns' => json_encode(['sumber.daya', 'sumber-daya*']),
                'roles' => null,
                'sort_order' => 5,
                'is_active' => true,
                'is_system' => true,
            ],
            [
                'slug' => 'visi-misi',
                'label' => 'Visi Misi',
                'icon' => 'building',
                'route_name' => 'visi.misi',
                'url' => '/visi-misi',
                'active_patterns' => json_encode(['visi.misi', 'visi-misi*']),
                'roles' => json_encode(['admin']),
                'sort_order' => 6,
                'is_active' => true,
                'is_system' => true,
            ],
        ];

        foreach ($defaults as $menu) {
            $exists = DB::table('sidebar_menus')->where('slug', $menu['slug'])->exists();
            if (!$exists) {
                DB::table('sidebar_menus')->insert(array_merge($menu, [
                    'parent_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sidebar_menus');
    }
};
