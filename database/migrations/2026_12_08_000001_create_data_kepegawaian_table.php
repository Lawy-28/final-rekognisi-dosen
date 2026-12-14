<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_kepegawaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->unique()->constrained('dosen')->onDelete('cascade');
            $table->string('tempat_lahir', 150)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat_rumah')->nullable();
            $table->text('nik')->nullable();
            $table->string('nomor_serdos', 100)->nullable();
            $table->string('jfa_jabatan', 150)->nullable();
            $table->date('jfa_tmt')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('bukti_path')->nullable();
            $table->string('bukti_nama_asli')->nullable();
            $table->string('bukti_mime', 120)->nullable();
            $table->unsignedBigInteger('bukti_size')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_kepegawaian');
    }
};
