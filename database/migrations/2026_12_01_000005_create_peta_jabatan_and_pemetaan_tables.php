<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peta_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_organisasi_id')->constrained('unit_organisasi')->restrictOnDelete();
            $table->string('kedudukan_peta', 150)->nullable();
            $table->string('nama_jabatan', 180)->index();
            $table->unsignedInteger('kebutuhan')->default(0);
            $table->string('jenis_jabatan', 60)->nullable()->index();
            $table->string('eselon', 40)->nullable()->index();
            $table->string('jabatan_fungsional', 150)->nullable();
            $table->string('jenjang', 80)->nullable()->index();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pemetaan_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja')->restrictOnDelete();
            $table->foreignId('unit_organisasi_id')->constrained('unit_organisasi')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['unit_kerja_id', 'unit_organisasi_id']);
        });

        Schema::create('pemetaan_jabatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jabatan_id')->constrained('jabatan')->restrictOnDelete();
            $table->foreignId('peta_jabatan_id')->constrained('peta_jabatan')->restrictOnDelete();
            $table->boolean('is_active')->default(true);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->unique(['jabatan_id', 'peta_jabatan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemetaan_jabatan');
        Schema::dropIfExists('pemetaan_unit');
        Schema::dropIfExists('peta_jabatan');
    }
};
