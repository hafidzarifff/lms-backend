<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\JadwalKursus;
use App\Models\MasterKursus;
use App\Models\MasterKelas;
use App\Models\Pengguna;
use Illuminate\Support\Str;
use App\Enums\RolePengguna;

class JadwalKursusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Pastikan ada data Master Kursus
        $kursus = MasterKursus::first();
        if (!$kursus) {
            $kursus = MasterKursus::create([
                'kode_mk' => 'KRS-101',
                'nama_mk' => 'Dasar Pemrograman',
                'deskripsi' => 'Belajar pemrograman dasar',
            ]);
        }

        // 2. Pastikan ada data Master Kelas
        $kelas = MasterKelas::first();
        if (!$kelas) {
            $kelas = MasterKelas::create([
                'nama_kelas' => 'Batch-1A',
                'kode_kelas' => 'B1A',
            ]);
        }

        // 3. Pastikan ada data Pengajar
        $pengajar = Pengguna::where('role', RolePengguna::Dosen)->first();
        if (!$pengajar) {
            $pengajar = Pengguna::create([
                'nama_lengkap' => 'Budi Pengajar',
                'role' => RolePengguna::Dosen,
                'email' => 'budi.pengajar@kursus.id',
                'password' => bcrypt('password'),
                'status_aktif' => true,
                'status_persetujuan' => 'Disetujui',
                'nomor_induk' => 'PGJ10101',
            ]);
        }

        // 4. Generate Token Enrollment yang unik
        do {
            $token = Str::upper(Str::random(6));
        } while (JadwalKursus::where('token_enrollment', $token)->exists());

        // 5. Insert Jadwal Kursus
        JadwalKursus::create([
            'id_mk' => $kursus->id_mk,
            'id_kelas' => $kelas->id_kelas,
            'id_dosen' => $pengajar->id_user,
            'hari' => 'Senin',
            'waktu_mulai' => '08:00',
            'waktu_berakhir' => '10:00',
            'token_enrollment' => $token,
        ]);

        $this->command->info('Jadwal Kursus berhasil di-seed.');
    }
}
