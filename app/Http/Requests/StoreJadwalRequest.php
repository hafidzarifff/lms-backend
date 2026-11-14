<?php

namespace App\Http\Requests;

use App\Enums\RolePengguna;
use App\Models\Pengguna;
use Illuminate\Foundation\Http\FormRequest;

class StoreJadwalRequest extends FormRequest
{
    /**
     * Menentukan apakah user memiliki otorisasi untuk request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk menyimpan data jadwal perkuliahan baru.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // ID Kursus wajib diisi, format UUID, dan harus ada di tabel master_kursus
            'id_mk' => ['required', 'uuid', 'exists:master_kursus,id_mk'],

            // ID Kelas wajib diisi, format UUID, dan harus ada di tabel master_kelas
            'id_kelas' => ['required', 'uuid', 'exists:master_kelas,id_kelas'],

            // ID Pengajar wajib diisi, format UUID, harus ada di tabel pengguna,
            // dan dipastikan role-nya adalah 'Dosen' melalui validasi kustom
            'id_dosen' => [
                'required',
                'uuid',
                'exists:pengguna,id_user',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $pengguna = Pengguna::find($value);
                    if ($pengguna && $pengguna->role !== RolePengguna::Dosen) {
                        $fail('Pengguna yang dipilih bukan berstatus Pengajar.');
                    }
                },
            ],

            // Jumlah sesi pertemuan wajib diisi, berupa angka minimal 1
            'jumlah_sesi' => ['required', 'integer', 'min:1'],

            // Waktu mulai wajib diisi, format HH:mm (24 jam)
            'waktu_mulai' => ['required', 'date_format:H:i'],

            // Waktu berakhir wajib diisi, format HH:mm, dan harus setelah waktu_mulai
            'waktu_berakhir' => ['required', 'date_format:H:i', 'after:waktu_mulai'],

            // Tanggal mulai wajib diisi, bertipe date
            'tanggal_mulai' => ['required', 'date'],
        ];
    }

    /**
     * Pesan error kustom dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id_mk.required'       => 'Kursus wajib dipilih.',
            'id_mk.uuid'           => 'Format ID kursus tidak valid.',
            'id_mk.exists'         => 'Kursus yang dipilih tidak ditemukan.',

            'id_kelas.required'    => 'Kelas wajib dipilih.',
            'id_kelas.uuid'        => 'Format ID kelas tidak valid.',
            'id_kelas.exists'      => 'Kelas yang dipilih tidak ditemukan.',

            'id_dosen.required'    => 'Pengajar wajib dipilih.',
            'id_dosen.uuid'        => 'Format ID pengajar tidak valid.',
            'id_dosen.exists'      => 'Pengajar yang dipilih tidak ditemukan.',

            'semester.required'    => 'Semester wajib diisi.',
            'semester.integer'     => 'Semester harus berupa angka.',
            'semester.min'         => 'Semester minimal bernilai 1.',
            'semester.max'         => 'Semester maksimal bernilai 14.',

            'fakultas.required'    => 'Fakultas wajib diisi.',
            'prodi.required'       => 'Program studi wajib diisi.',
            'tahun.required'       => 'Tahun ajaran wajib diisi.',
            'tahun.max'            => 'Tahun ajaran maksimal 9 karakter.',

            'jumlah_sesi.required' => 'Jumlah sesi pertemuan wajib diisi.',
            'jumlah_sesi.integer'  => 'Jumlah sesi pertemuan harus berupa angka.',
            'jumlah_sesi.min'      => 'Jumlah sesi pertemuan minimal 1.',

            'waktu_mulai.required'     => 'Waktu mulai wajib diisi.',
            'waktu_mulai.date_format'  => 'Format waktu mulai tidak valid. Gunakan format HH:mm.',

            'waktu_berakhir.required'    => 'Waktu berakhir wajib diisi.',
            'waktu_berakhir.date_format' => 'Format waktu berakhir tidak valid. Gunakan format HH:mm.',
            'waktu_berakhir.after'       => 'Waktu berakhir harus setelah waktu mulai.',

            'tanggal_mulai.required'     => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date'         => 'Format tanggal mulai tidak valid.',
        ];
    }
}
