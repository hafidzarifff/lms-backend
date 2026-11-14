<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKursusRequest;
use App\Http\Requests\UpdateKursusRequest;
use App\Models\MasterKursus;
use Illuminate\Http\JsonResponse;

class KursusController extends Controller
{
    /**
     * Mengambil daftar seluruh data master kursus (Read All).
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $request = request();

        $perPage = min((int) $request->query('per_page', 20), 100);

        $kursus = MasterKursus::query()
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_mk', 'ilike', "%{$search}%")
                        ->orWhere('nama_mk', 'ilike', "%{$search}%")
                        ->orWhere('deskripsi', 'ilike', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($kursus, 200);
    }

    /**
     * Mengambil detail satu data kursus berdasarkan ID (Read One).
     *
     * @param string $id_mk
     * @return JsonResponse
     */
    public function show(string $id_mk): JsonResponse
    {
        $kursus = MasterKursus::find($id_mk);

        if (!$kursus) {
            return response()->json([
                'message' => 'Data kursus tidak ditemukan.'
            ], 404);
        }

        return response()->json($kursus, 200);
    }

    /**
     * Menyimpan data master kursus baru (Create).
     *
     * @param StoreKursusRequest $request
     * @return JsonResponse
     */
    public function store(StoreKursusRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        $kursus = MasterKursus::create($validatedData);

        return response()->json([
            'message' => 'Master kursus berhasil ditambahkan.',
            'data'    => $kursus,
        ], 201);
    }

    /**
     * Memperbarui data master kursus yang sudah ada (Update).
     *
     * @param UpdateKursusRequest $request
     * @param string $id_mk
     * @return JsonResponse
     */
    public function update(UpdateKursusRequest $request, string $id_mk): JsonResponse
    {
        $kursus = MasterKursus::find($id_mk);

        if (!$kursus) {
            return response()->json([
                'message' => 'Data kursus tidak ditemukan.'
            ], 404);
        }

        $validatedData = $request->validated();

        $kursus->update($validatedData);

        return response()->json([
            'message' => 'Master kursus berhasil diperbarui.',
        ], 200);
    }

    /**
     * Menghapus data master kursus dari database (Delete).
     *
     * @param string $id_mk
     * @return JsonResponse
     */
    public function destroy(string $id_mk): JsonResponse
    {
        $kursus = MasterKursus::find($id_mk);

        if (!$kursus) {
            return response()->json([
                'message' => 'Data kursus tidak ditemukan.'
            ], 404);
        }

        $kursus->delete();

        return response()->json([
            'message' => 'Master kursus berhasil dihapus.',
        ], 200);
    }
}
