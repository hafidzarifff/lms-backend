<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Normalisasi 3NF (Third Normal Form) untuk Sistem Short Course (Kursus):
     * 1. Menghapus atribut akademik perguruan tinggi yang redundan/tidak relevan
     *    (sks, semester, fakultas, prodi, tahun, tahun_angkatan) beserta index-nya.
     * 2. Mengubah nama tabel fisik:
     *    - master_mata_kuliah -> master_kursus
     *    - jadwal_perkuliahan -> jadwal_kursus
     */
    public function up(): void
    {
        // 1. Bersihkan index & kolom akademik dari master_mata_kuliah
        Schema::table('master_mata_kuliah', function (Blueprint $table) {
            $table->dropIndex('idx_mk_semester');
            $table->dropIndex('idx_mk_sks');
        });

        Schema::table('master_mata_kuliah', function (Blueprint $table) {
            $table->dropColumn(['sks', 'semester', 'fakultas', 'prodi']);
        });

        // 2. Bersihkan index & kolom akademik dari master_kelas
        Schema::table('master_kelas', function (Blueprint $table) {
            $table->dropIndex('idx_kelas_tahun_angkatan');
        });

        Schema::table('master_kelas', function (Blueprint $table) {
            $table->dropColumn(['tahun_angkatan', 'fakultas', 'prodi']);
        });

        // 3. Bersihkan index & kolom akademik dari jadwal_perkuliahan
        Schema::table('jadwal_perkuliahan', function (Blueprint $table) {
            $table->dropIndex('idx_jadwal_semester');
            $table->dropIndex('idx_jadwal_tahun');
        });

        Schema::table('jadwal_perkuliahan', function (Blueprint $table) {
            $table->dropColumn(['sks', 'semester', 'fakultas', 'prodi', 'tahun']);
        });

        // 4. Rename tabel fisik sesuai terminologi Sistem Short Course
        Schema::rename('master_mata_kuliah', 'master_kursus');
        Schema::rename('jadwal_perkuliahan', 'jadwal_kursus');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Kembalikan nama tabel fisik
        Schema::rename('master_kursus', 'master_mata_kuliah');
        Schema::rename('jadwal_kursus', 'jadwal_perkuliahan');

        // 2. Kembalikan kolom & index pada master_mata_kuliah
        Schema::table('master_mata_kuliah', function (Blueprint $table) {
            $table->integer('sks')->nullable()->default(0);
            $table->integer('semester')->nullable();
            $table->string('fakultas', 100)->nullable();
            $table->string('prodi', 100)->nullable();
            $table->index('semester', 'idx_mk_semester');
            $table->index('sks', 'idx_mk_sks');
        });

        // 3. Kembalikan kolom & index pada master_kelas
        Schema::table('master_kelas', function (Blueprint $table) {
            $table->string('tahun_angkatan', 9)->nullable();
            $table->string('fakultas', 100)->nullable();
            $table->string('prodi', 100)->nullable();
            $table->index('tahun_angkatan', 'idx_kelas_tahun_angkatan');
        });

        // 4. Kembalikan kolom & index pada jadwal_perkuliahan
        Schema::table('jadwal_perkuliahan', function (Blueprint $table) {
            $table->integer('sks')->nullable()->default(0);
            $table->string('fakultas', 100)->nullable();
            $table->string('prodi', 100)->nullable();
            $table->string('tahun', 20)->nullable();
            $table->integer('semester')->nullable();
            $table->index('semester', 'idx_jadwal_semester');
            $table->index('tahun', 'idx_jadwal_tahun');
        });
    }
};
