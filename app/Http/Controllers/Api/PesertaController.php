<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesertaRequest;
use App\Http\Requests\UpdatePesertaRequest;
use App\Models\Pengguna;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\JsonResponse;

class PesertaController extends Controller
{
    /**
     * Menyimpan data peserta baru yang diinput oleh Admin.
     *
     * @param  StorePesertaRequest  $request
     * @return JsonResponse
     */
    public function store(StorePesertaRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        $email = $validatedData['nomor_induk'] . '@mhs.uika.ac.id';
        $passwordPlain = 'Mhs' . $validatedData['nomor_induk'];
        $passwordHashed = Hash::make($passwordPlain);

        Pengguna::create([
            'role'               => 'Mahasiswa',
            'nama_lengkap'       => $validatedData['nama_lengkap'],
            'nomor_induk'        => $validatedData['nomor_induk'],
            'email'              => $email,
            'password'           => $passwordHashed,
            'fakultas'           => $validatedData['fakultas'],
            'prodi'              => $validatedData['prodi'],
            'angkatan'           => $validatedData['angkatan'],
            'status_aktif'       => true,
            'status_persetujuan' => 'Disetujui',
            'is_first_login'     => true,
        ]);

        return response()->json([
            'message' => 'Data peserta berhasil ditambahkan. Email dan sandi default telah dibuat.'
        ], 201);
    }

    /**
     * Mengambil daftar data peserta (Read All).
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $request = request();

        $perPage = min((int) $request->query('per_page', 20), 100);

        $mahasiswa = Pengguna::where('role', 'Mahasiswa')
            ->when($request->query('search'), function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'ilike', "%{$search}%")
                        ->orWhere('nomor_induk', 'ilike', "%{$search}%")
                        ->orWhere('email', 'ilike', "%{$search}%");
                });
            })
            ->when($request->has('status_aktif'), function ($q) use ($request) {
                $q->where('status_aktif', filter_var($request->query('status_aktif'), FILTER_VALIDATE_BOOLEAN));
            })
            ->when($request->query('angkatan'), function ($q, $angkatan) {
                $q->where('angkatan', $angkatan);
            })
            ->when($request->query('fakultas'), function ($q, $fakultas) {
                $q->where('fakultas', 'ilike', "%{$fakultas}%");
            })
            ->when($request->query('prodi'), function ($q, $prodi) {
                $q->where('prodi', 'ilike', "%{$prodi}%");
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json($mahasiswa, 200);
    }

    /**
     * Mengambil detail satu data peserta (Read One).
     *
     * @param  string  $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        $mahasiswa = Pengguna::where('id_user', $id)
            ->where('role', 'Mahasiswa')
            ->first();

        if (!$mahasiswa) {
            return response()->json([
                'message' => 'Data peserta tidak ditemukan.'
            ], 404);
        }

        return response()->json($mahasiswa, 200);
    }

    /**
     * Memperbarui data peserta (Update).
     *
     * @param  UpdatePesertaRequest  $request
     * @param  string  $id
     * @return JsonResponse
     */
    public function update(UpdatePesertaRequest $request, $id): JsonResponse
    {
        $mahasiswa = Pengguna::where('id_user', $id)
            ->where('role', 'Mahasiswa')
            ->first();

        if (!$mahasiswa) {
            return response()->json([
                'message' => 'Data peserta tidak ditemukan.'
            ], 404);
        }

        $validatedData = $request->validated();

        if ($mahasiswa->nomor_induk !== $validatedData['nomor_induk']) {
            $mahasiswa->email = $validatedData['nomor_induk'] . '@mhs.uika.ac.id';
        }

        $mahasiswa->nama_lengkap = $validatedData['nama_lengkap'];
        $mahasiswa->nomor_induk  = $validatedData['nomor_induk'];
        $mahasiswa->fakultas     = $validatedData['fakultas'];
        $mahasiswa->prodi        = $validatedData['prodi'];
        $mahasiswa->angkatan     = $validatedData['angkatan'];
        $mahasiswa->status_aktif = $validatedData['status_aktif'];

        $mahasiswa->save();

        return response()->json([
            'message' => 'Data peserta berhasil diperbarui.'
        ], 200);
    }

    /**
     * Menghapus data peserta (Delete).
     *
     * @param  string  $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        $mahasiswa = Pengguna::where('id_user', $id)
            ->where('role', 'Mahasiswa')
            ->first();

        if (!$mahasiswa) {
            return response()->json([
                'message' => 'Data peserta tidak ditemukan.'
            ], 404);
        }

        $mahasiswa->delete();

        return response()->json([
            'message' => 'Data peserta berhasil dihapus.'
        ], 200);
    }
}
