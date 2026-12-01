<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 30)->unique();
            $table->string('nama_pegawai', 150)->index();
            $table->string('golongan', 30)->nullable()->index();
            $table->string('pangkat', 100)->nullable();
            $table->date('tmt_pangkat_golongan')->nullable();
            $table->string('jenis_asn', 30)->index();
            $table->string('status', 60)->nullable()->index();
            $table->string('jfu_jft', 50)->nullable();
            $table->string('grade', 20)->nullable();
            $table->string('pendidikan', 50)->nullable()->index();
            $table->string('jurusan_pendidikan', 150)->nullable();
            $table->string('diklat_pengawas_perikanan', 255)->nullable();
            $table->string('lhkpn', 100)->nullable();
            $table->string('polsus_nomor_sertifikat', 100)->nullable();
            $table->string('no_hp', 30)->nullable();
            $table->string('email_aktif', 150)->nullable();
            $table->string('email_kkp', 150)->nullable();

            $table->foreignId('jenis_asn_id')->nullable()->constrained('jenis_asn')->nullOnDelete();
            $table->foreignId('status_kepegawaian_id')->nullable()->constrained('status_kepegawaian')->nullOnDelete();
            $table->foreignId('pangkat_golongan_id')->nullable()->constrained('pangkat_golongan')->nullOnDelete();
            $table->foreignId('jenjang_pendidikan_id')->nullable()->constrained('jenjang_pendidikan')->nullOnDelete();

            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('penempatan_pegawai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pegawai_id')->constrained('pegawai')->cascadeOnDelete();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->restrictOnDelete();
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->boolean('is_current')->default(true);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->index(['pegawai_id', 'is_current']);
            $table->index(['unit_kerja_id', 'is_current']);
            $table->index(['jabatan_id', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penempatan_pegawai');
        Schema::dropIfExists('pegawai');
    }
};
