<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJadwalRequest;
use App\Http\Requests\UpdateJadwalRequest;
use App\Models\JadwalKursus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class JadwalKursusController extends Controller
{
    /**
     * Mengambil daftar seluruh jadwal kursus (Read All).
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $request = request();

        $perPage = min((int) $request->query('per_page', 20), 100);

        $jadwal = JadwalKursus::with([
                'mataKuliah:id_mk,kode_mk,nama_mk',
                'kelas:id_kelas,kode_kelas,nama_kelas',
                'dosen:id_user,nama_lengkap,nomor_induk',
            ])
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('mataKuliah', function ($mk) use ($search) {
                            $mk->where('nama_mk', 'ilike', "%{$search}%")
                               ->orWhere('kode_mk', 'ilike', "%{$search}%");
                        })
                        ->orWhereHas('kelas', function ($k) use ($search) {
                            $k->where('nama_kelas', 'ilike', "%{$search}%");
                        })
                        ->orWhereHas('dosen', function ($d) use ($search) {
                            $d->where('nama_lengkap', 'ilike', "%{$search}%")
                              ->orWhere('nomor_induk', 'ilike', "%{$search}%");
                        });
                });
            })
            ->when($request->query('hari'), function ($q, $hari) {
                $q->where('hari', $hari);
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($jadwal, 200);
    }

    /**
     * Mengambil daftar jadwal yang sudah dikelompokkan per pengajar + kursus.
     *
     * @return JsonResponse
     */
    public function grouped(): JsonResponse
    {
        $request = request();
        $perPage = min((int) $request->query('per_page', 20), 100);

        $query = JadwalKursus::with([
                'mataKuliah:id_mk,kode_mk,nama_mk,deskripsi',
                'kelas:id_kelas,kode_kelas,nama_kelas',
                'dosen:id_user,nama_lengkap,nomor_induk',
            ])
            ->withCount('pesertaKelas')
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->whereHas('mataKuliah', function ($mk) use ($search) {
                            $mk->where('nama_mk', 'ilike', "%{$search}%")
                               ->orWhere('kode_mk', 'ilike', "%{$search}%");
                        })
                        ->orWhereHas('dosen', function ($d) use ($search) {
                            $d->where('nama_lengkap', 'ilike', "%{$search}%")
                              ->orWhere('nomor_induk', 'ilike', "%{$search}%");
                        });
                });
            })
            ->when($request->query('nidn'), function ($q, $nidn) {
                $q->whereHas('dosen', function ($d) use ($nidn) {
                    $d->where('nomor_induk', $nidn);
                });
            })
            ->orderBy('created_at', 'desc');

        $all = $query->get();

        $grouped = $all->groupBy(function ($j) {
            return ($j->id_dosen ?? 'no_dosen') . '_' . ($j->id_mk ?? 'no_mk');
        })->map(function ($items) {
            /** @var JadwalKursus $first */
            $first = $items->first();

            return [
                'id_jadwal'       => $first->id_jadwal,
                'id_mk'           => $first->id_mk,
                'id_dosen'        => $first->id_dosen,
                'kode_mk'         => $first->mataKuliah?->kode_mk,
                'nama_mk'         => $first->mataKuliah?->nama_mk,
                'deskripsi'       => $first->mataKuliah?->deskripsi,
                'nama_dosen'      => $first->dosen?->nama_lengkap,
                'nidn'            => $first->dosen?->nomor_induk,
                'jumlah_kelas'    => $items->count(),
                'kelas_list'      => $items->map(fn($j) => [
                    'id_jadwal'        => $j->id_jadwal,
                    'id_kelas'         => $j->id_kelas,
                    'nama_kelas'       => $j->kelas?->nama_kelas,
                    'kode_kelas'       => $j->kelas?->kode_kelas,
                    'hari'             => $j->hari,
                    'waktu_mulai'      => $j->waktu_mulai,
                    'waktu_berakhir'   => $j->waktu_berakhir,
                    'token_enrollment' => $j->token_enrollment,
                    'akses_bebas'      => $j->akses_bebas,
                    'total_mahasiswa'  => $j->peserta_kelas_count,
                ])->values(),
            ];
        })->values();

        $page     = max(1, (int) $request->query('page', 1));
        $total    = $grouped->count();
        $items    = $grouped->slice(($page - 1) * $perPage, $perPage)->values();
        $lastPage = max(1, (int) ceil($total / $perPage));

        return response()->json([
            'data'         => $items,
            'current_page' => $page,
            'last_page'    => $lastPage,
            'per_page'     => $perPage,
            'total'        => $total,
        ], 200);
    }

    /**
     * Mengambil detail satu jadwal kursus berdasarkan ID (Read One).
     *
     * @param string $id_jadwal
     * @return JsonResponse
     */
    public function show(string $id_jadwal): JsonResponse
    {
        $jadwal = JadwalKursus::with(['mataKuliah', 'kelas', 'dosen'])
            ->find($id_jadwal);

        if (!$jadwal) {
            return response()->json([
                'message' => 'Data jadwal kursus tidak ditemukan.'
            ], 404);
        }

        return response()->json($jadwal, 200);
    }

    /**
     * Menyimpan data jadwal kursus baru (Create).
     *
     * @param StoreJadwalRequest $request
     * @return JsonResponse
     */
    public function store(StoreJadwalRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        do {
            $token = Str::upper(Str::random(6));
        } while (JadwalKursus::where('token_enrollment', $token)->exists());

        $validatedData['token_enrollment'] = $token;

        $jadwal = DB::transaction(function () use ($validatedData) {
            $sesiPertemuan = [];
            $validatedData['hari'] = \Carbon\Carbon::parse($validatedData['tanggal_mulai'])->locale('id')->dayName;

            $jadwal = JadwalKursus::create($validatedData);

            $tanggalMulai = \Carbon\Carbon::parse($jadwal->tanggal_mulai);
            $waktuMulai = $jadwal->waktu_mulai;
            $waktuBerakhir = $jadwal->waktu_berakhir;
            $now = now();

            for ($i = 1; $i <= $jadwal->jumlah_sesi; $i++) {
                $sesiPertemuan[] = [
                    'id_sesi'             => (string) Str::uuid(),
                    'id_jadwal'           => $jadwal->id_jadwal,
                    'pertemuan_ke'        => $i,
                    'judul_sesi'          => "Pertemuan ke-{$i}",
                    'tanggal_pelaksanaan' => $tanggalMulai->copy()->addWeeks($i - 1)->format('Y-m-d'),
                    'jam_mulai'           => $waktuMulai,
                    'jam_berakhir'        => $waktuBerakhir,
                    'metode_pertemuan'    => 'asynchronous',
                    'materi'              => '-',
                    'status'              => 'TERJADWAL',
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
            }

            \App\Models\SesiPertemuan::insert($sesiPertemuan);

            return $jadwal;
        });

        $jadwal->load(['mataKuliah', 'kelas', 'dosen']);

        return response()->json([
            'message' => 'Jadwal kursus berhasil ditambahkan.',
            'data'    => $jadwal,
        ], 201);
    }

    /**
     * Memperbarui data jadwal kursus yang sudah ada (Update).
     *
     * @param UpdateJadwalRequest $request
     * @param string $id_jadwal
     * @return JsonResponse
     */
    public function update(UpdateJadwalRequest $request, string $id_jadwal): JsonResponse
    {
        $jadwal = JadwalKursus::find($id_jadwal);

        if (!$jadwal) {
            return response()->json([
                'message' => 'Data jadwal kursus tidak ditemukan.'
            ], 404);
        }

        $validatedData = $request->validated();

        if (isset($validatedData['tanggal_mulai'])) {
            $validatedData['hari'] = \Carbon\Carbon::parse($validatedData['tanggal_mulai'])->locale('id')->dayName;
        }

        $waktuMulaiBerubah = isset($validatedData['waktu_mulai']) && $validatedData['waktu_mulai'] !== $jadwal->waktu_mulai;
        $waktuBerakhirBerubah = isset($validatedData['waktu_berakhir']) && $validatedData['waktu_berakhir'] !== $jadwal->waktu_berakhir;

        $jadwal->update($validatedData);

        if ($waktuMulaiBerubah || $waktuBerakhirBerubah) {
            \App\Models\SesiPertemuan::where('id_jadwal', $id_jadwal)
                ->where('status', 'TERJADWAL')
                ->update([
                    'jam_mulai' => $jadwal->waktu_mulai,
                    'jam_berakhir' => $jadwal->waktu_berakhir,
                ]);
        }

        return response()->json([
            'message' => 'Jadwal kursus berhasil diperbarui.',
        ], 200);
    }

    /**
     * Menghapus data jadwal kursus dari database (Delete).
     *
     * @param string $id_jadwal
     * @return JsonResponse
     */
    public function destroy(string $id_jadwal): JsonResponse
    {
        $jadwal = JadwalKursus::find($id_jadwal);

        if (!$jadwal) {
            return response()->json([
                'message' => 'Data jadwal kursus tidak ditemukan.'
            ], 404);
        }

        $jadwal->delete();

        return response()->json([
            'message' => 'Jadwal kursus berhasil dihapus.',
        ], 200);
    }

    /**
     * Mengubah status akses bebas pada jadwal kursus.
     *
     * @param \Illuminate\Http\Request $request
     * @param string $id_jadwal
     * @return JsonResponse
     */
    public function toggleAksesBebas(\Illuminate\Http\Request $request, string $id_jadwal): JsonResponse
    {
        $jadwal = JadwalKursus::find($id_jadwal);

        if (!$jadwal) {
            return response()->json([
                'message' => 'Data jadwal kursus tidak ditemukan.'
            ], 404);
        }

        $request->validate([
            'akses_bebas' => 'required|boolean'
        ]);

        $jadwal->update([
            'akses_bebas' => $request->akses_bebas
        ]);

        return response()->json([
            'message' => 'Akses bebas berhasil diperbarui.',
            'data' => $jadwal
        ], 200);
    }
}
