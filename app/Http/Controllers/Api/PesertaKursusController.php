<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JadwalKursus;
use App\Models\PesertaKelas;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class PesertaKursusController extends Controller
{
    /**
     * Mengambil daftar kursus yang sudah diambil dan yang tersedia untuk peserta.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $enrolledPeserta = PesertaKelas::where('id_mahasiswa', $user->id_user)->get();
        $enrolledJadwalIds = $enrolledPeserta->pluck('id_jadwal')->filter()->toArray();

        if (!empty($enrolledJadwalIds)) {
            $jadwalDiambil = JadwalKursus::with(['mataKuliah', 'kelas', 'dosen'])
                ->withExists(['sesiPertemuan as has_tugas' => function ($query) {
                    $query->whereHas('tugas');
                }])
                ->withExists(['sesiPertemuan as has_materi' => function ($query) {
                    $query->whereHas('materiPembelajaran');
                }])
                ->whereIn('id_jadwal', $enrolledJadwalIds)
                ->get();
        } else {
            $jadwalDiambil = collect();
        }

        $jadwalTersediaQuery = JadwalKursus::with(['mataKuliah', 'kelas', 'dosen'])
            ->withExists(['sesiPertemuan as has_tugas' => function ($query) {
                $query->whereHas('tugas');
            }])
            ->withExists(['sesiPertemuan as has_materi' => function ($query) {
                $query->whereHas('materiPembelajaran');
            }]);

        if (!empty($enrolledJadwalIds)) {
            $jadwalTersediaQuery->whereNotIn('id_jadwal', $enrolledJadwalIds);
        }

        $jadwalTersedia = $jadwalTersediaQuery->get();

        $formatJadwal = function ($j) {
            return [
                'id' => $j->id_jadwal,
                'title' => $j->mataKuliah ? $j->mataKuliah->nama_mk : 'Tanpa Kursus',
                'type' => ($j->kelas ? $j->kelas->nama_kelas : 'Kelas'),
                'time' => $j->hari . ', ' . ($j->waktu_mulai ? substr($j->waktu_mulai, 0, 5) : '00:00') . ' - ' . ($j->waktu_berakhir ? substr($j->waktu_berakhir, 0, 5) : '00:00'),
                'dosen' => $j->dosen ? $j->dosen->nama_lengkap : 'Tanpa Pengajar',
                'role' => 'Pengajar pengampu',
                'avatar' => $j->dosen && $j->dosen->foto_profil
                            ? request()->getSchemeAndHttpHost() . '/storage/' . $j->dosen->foto_profil
                            : 'https://api.dicebear.com/7.x/initials/png?seed=' . urlencode($j->dosen ? $j->dosen->nama_lengkap : 'Pengajar') . '&backgroundColor=116E63&textColor=ffffff',
                'image' => $j->mataKuliah && $j->mataKuliah->banner
                            ? request()->getSchemeAndHttpHost() . '/storage/' . $j->mataKuliah->banner
                            : 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=600&q=80',
                'hari' => $j->hari,
                'kelas' => $j->kelas ? $j->kelas->nama_kelas : 'Unknown',
                'deskripsi' => $j->mataKuliah->deskripsi ?? 'Tidak ada deskripsi tersedia.',
                'has_tugas' => $j->has_tugas ?? false,
                'has_materi' => $j->has_materi ?? false,
            ];
        };

        $diambilFormatted = $jadwalDiambil->map($formatJadwal)->values();
        $tersediaFormatted = $jadwalTersedia->map($formatJadwal)->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'diambil' => $diambilFormatted,
                'tersedia' => $tersediaFormatted,
            ]
        ], 200);
    }

    /**
     * Mengambil daftar kursus yang tersedia untuk guest.
     */
    public function guestIndex(): JsonResponse
    {
        $jadwalTersedia = JadwalKursus::with(['mataKuliah', 'kelas', 'dosen'])
            ->withCount('pesertaKelas')
            ->withExists(['sesiPertemuan as has_tugas' => function ($query) {
                $query->whereHas('tugas');
            }])
            ->withExists(['sesiPertemuan as has_materi' => function ($query) {
                $query->whereHas('materiPembelajaran');
            }])
            ->orderByDesc('peserta_kelas_count')
            ->take(5)
            ->get();

        $formatJadwal = function ($j) {
            return [
                'id' => $j->id_jadwal,
                'title' => $j->mataKuliah ? $j->mataKuliah->nama_mk : 'Tanpa Kursus',
                'type' => ($j->kelas ? $j->kelas->nama_kelas : 'Kelas'),
                'time' => $j->hari . ', ' . ($j->waktu_mulai ? substr($j->waktu_mulai, 0, 5) : '00:00') . ' - ' . ($j->waktu_berakhir ? substr($j->waktu_berakhir, 0, 5) : '00:00'),
                'dosen' => $j->dosen ? $j->dosen->nama_lengkap : 'Tanpa Pengajar',
                'role' => 'Pengajar pengampu',
                'avatar' => $j->dosen && $j->dosen->foto_profil
                            ? request()->getSchemeAndHttpHost() . '/storage/' . $j->dosen->foto_profil
                            : 'https://api.dicebear.com/7.x/initials/png?seed=' . urlencode($j->dosen ? $j->dosen->nama_lengkap : 'Pengajar') . '&backgroundColor=116E63&textColor=ffffff',
                'image' => $j->mataKuliah && $j->mataKuliah->banner
                            ? request()->getSchemeAndHttpHost() . '/storage/' . $j->mataKuliah->banner
                            : 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=600&q=80',
                'hari' => $j->hari,
                'kelas' => $j->kelas ? $j->kelas->nama_kelas : 'Unknown',
                'deskripsi' => $j->mataKuliah->deskripsi ?? 'Tidak ada deskripsi tersedia.',
                'has_tugas' => $j->has_tugas ?? false,
                'has_materi' => $j->has_materi ?? false,
            ];
        };

        $tersediaFormatted = $jadwalTersedia->map($formatJadwal)->values();

        return response()->json([
            'status' => 'success',
            'data' => [
                'diambil' => [],
                'tersedia' => $tersediaFormatted,
            ]
        ], 200);
    }
}
