<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengajuan', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('bidang_id')->constrained('bidangs')->restrictOnDelete();
            $table->string('nama_ketua', 150);
            $table->string('email_ketua', 150);
            $table->string('jenjang', 30);
            $table->string('asal_instansi', 200);
            $table->string('jurusan', 150);
            $table->string('nomor_induk', 60);
            $table->string('no_hp', 30);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 30)->default('menunggu')->index();
            $table->text('catatan_pendaftar')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuans');
    }
};
