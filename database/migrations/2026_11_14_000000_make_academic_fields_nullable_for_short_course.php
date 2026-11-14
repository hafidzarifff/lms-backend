<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transisi ke sistem Kursus (Short Course): atribut akademik
     * (SKS, semester, angkatan) tidak lagi wajib diisi.
     */
    public function up(): void
    {
        Schema::table('master_mata_kuliah', function (Blueprint $table) {
            $table->integer('sks')->nullable()->change();
        });

        Schema::table('master_kelas', function (Blueprint $table) {
            $table->string('tahun_angkatan')->nullable()->change();
        });

        Schema::table('jadwal_perkuliahan', function (Blueprint $table) {
            $table->integer('sks')->nullable()->change();
            $table->integer('semester')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja tidak dikembalikan ke NOT NULL agar data kursus tanpa atribut akademik tidak gagal rollback.
    }
};
