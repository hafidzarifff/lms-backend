<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\UpdateVerifikasiPengajarRequest;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;

class VerifikasiPengajarController extends Controller
{
    /**
     * Menampilkan daftar antrean registrasi pengajar.
     *
     * @param  Request  $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 20), 100);

        $query = Pengguna::where('role', 'Dosen');

        if ($request->has('status')) {
            $query->where('status_persetujuan', $request->query('status'));
        }

        if ($request->query('search')) {
            $search = $request->query('search');
            $query->where(function ($sub) use ($search) {
                $sub->where('nama_lengkap', 'ilike', "%{$search}%")
                    ->orWhere('nomor_induk', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        if ($request->query('fakultas')) {
            $query->where('fakultas', 'ilike', '%' . $request->query('fakultas') . '%');
        }

        if ($request->query('prodi')) {
            $query->where('prodi', 'ilike', '%' . $request->query('prodi') . '%');
        }

        $dosen = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return response()->json($dosen, 200);
    }

    /**
     * Memproses persetujuan atau penolakan registrasi pengajar.
     *
     * @param  UpdateVerifikasiPengajarRequest  $request
     * @param  string  $id_user
     * @return JsonResponse
     */
    public function updateStatus(UpdateVerifikasiPengajarRequest $request, $id_user): JsonResponse
    {
        $dosen = Pengguna::where('id_user', $id_user)
            ->where('role', 'Dosen')
            ->first();

        if (!$dosen) {
            return response()->json([
                'message' => 'Data pengajar tidak ditemukan.'
            ], 404);
        }

        $validatedData = $request->validated();
        $statusBaru = $validatedData['status_persetujuan'];

        if ($statusBaru === 'Disetujui') {
            $dosen->status_persetujuan = 'Disetujui';
            $dosen->status_aktif = true;
            $message = 'Registrasi pengajar berhasil disetujui.';
        } else {
            $dosen->status_persetujuan = 'Ditolak';
            $dosen->status_aktif = false;
            $message = 'Registrasi pengajar telah ditolak.';
        }

        $dosen->save();

        return response()->json([
            'message' => $message
        ], 200);
    }
}
