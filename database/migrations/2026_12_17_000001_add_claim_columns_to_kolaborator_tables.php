<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar seluruh tabel kolaborator (10 modul utama + kategori dinamis).
     *
     * @var array<int, string>
     */
    private array $tables = [
        'kolaborator_rekognisi',
        'kolaborator_rekognisi_lainnyas',
        'kolaborator_publikasi',
        'kolaborator_penelitian',
        'kolaborator_pengabdian',
        'kolaborator_hki',
        'kolaborator_visiting_lectures',
        'kolaborator_penghargaans',
        'kolaborator_sertifikasis',
        'kolaborator_anggota_profesis',
        'dynamic_rekognisi_collaborators',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (!Schema::hasColumn($tableName, 'claim_status')) {
                    // Default 'claimed' menjaga kompatibilitas data kolaborator lama;
                    // seluruh penambahan kolaborator baru lewat aplikasi ditetapkan 'pending'.
                    $table->string('claim_status', 20)->default('claimed');
                }
                if (!Schema::hasColumn($tableName, 'claimed_at')) {
                    $table->timestamp('claimed_at')->nullable();
                }
                if (!Schema::hasColumn($tableName, 'claim_note')) {
                    $table->text('claim_note')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $columns = array_values(array_filter(
                ['claim_status', 'claimed_at', 'claim_note'],
                fn (string $col): bool => Schema::hasColumn($tableName, $col)
            ));

            if (!empty($columns)) {
                Schema::table($tableName, function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }
};
