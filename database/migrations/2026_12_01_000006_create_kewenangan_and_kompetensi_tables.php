<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kewenangan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kewenangan', 150)->unique();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pegawai_kewenangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->foreignId('kewenangan_id')->constrained('kewenangan')->restrictOnDelete();
            $table->string('nomor_sk', 120)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['pegawai_id', 'kewenangan_id']);
        });

        Schema::create('pengawas_perikanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->unique()->constrained('pegawai')->cascadeOnDelete();
            $table->string('nama_organisasi', 200)->nullable();
            $table->foreignId('kewenangan_id')->nullable()->constrained('kewenangan')->nullOnDelete();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('data_polsus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->unique()->constrained('pegawai')->cascadeOnDelete();
            $table->string('no_kta', 100)->unique();
            $table->date('tanggal_terbit')->nullable();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('data_ppns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->unique()->constrained('pegawai')->cascadeOnDelete();
            $table->string('instansi', 150)->nullable();
            $table->string('nomor_skep_ppns', 120)->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('wilayah_kerja', 200)->nullable();
            $table->string('nomor_kta_ppns', 120)->nullable()->index();
            $table->date('tanggal_kta')->nullable();
            $table->date('masa_berlaku_kta')->nullable()->index();
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('ppns_dokumen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('data_ppns_id')->constrained('data_ppns')->cascadeOnDelete();
            $table->string('kategori_dokumen', 60)->index();
            $table->string('nama_file_asli', 255);
            $table->string('path_file', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('ukuran_file')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppns_dokumen');
        Schema::dropIfExists('data_ppns');
        Schema::dropIfExists('data_polsus');
        Schema::dropIfExists('pengawas_perikanan');
        Schema::dropIfExists('pegawai_kewenangan');
        Schema::dropIfExists('kewenangan');
    }
};
