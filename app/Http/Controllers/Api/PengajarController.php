<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePengajarRequest;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;

class PengajarController extends Controller
{
    /**
     * Memperbarui data pengajar berdasarkan ID.
     *
     * @param UpdatePengajarRequest $request
     * @param string $id
     * @return JsonResponse
     */
    public function update(UpdatePengajarRequest $request, string $id): JsonResponse
    {
        $dosen = Pengguna::find($id);

        if (!$dosen || $dosen->role->value !== 'Dosen') {
            return response()->json([
                'message' => 'Data pengajar tidak ditemukan.'
            ], 404);
        }

        $validatedData = $request->validated();

        $dosen->update([
            'nama_lengkap' => $validatedData['nama_lengkap'],
            'nomor_induk' => $validatedData['nomor_induk'],
            'email' => $validatedData['email'],
            'fakultas' => $validatedData['fakultas'],
            'prodi' => $validatedData['prodi'],
            'status_aktif' => $validatedData['status_aktif'],
            'status_persetujuan' => $validatedData['status_persetujuan'],
        ]);

        return response()->json([
            'message' => 'Data pengajar berhasil diperbarui.'
        ], 200);
    }

    /**
     * Menghapus data pengajar berdasarkan ID.
     *
     * @param string $id
     * @return JsonResponse
     */
    public function destroy(string $id): JsonResponse
    {
        $dosen = Pengguna::find($id);

        if (!$dosen || $dosen->role->value !== 'Dosen') {
            return response()->json([
                'message' => 'Data pengajar tidak ditemukan.'
            ], 404);
        }

        $dosen->delete();

        return response()->json([
            'message' => 'Data pengajar berhasil dihapus.'
        ], 200);
    }
}
