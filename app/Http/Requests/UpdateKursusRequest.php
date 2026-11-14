<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKursusRequest extends FormRequest
{
    /**
     * Menentukan apakah user memiliki otorisasi untuk request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk memperbarui data kursus.
     * Kode kursus tetap harus unik, namun mengecualikan record yang sedang di-update.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Kode kursus wajib diisi, bertipe string, maksimal 10 karakter,
            // unik di tabel master_kursus KECUALI untuk id_mk yang sedang di-update
            'kode_mk' => [
                'required',
                'string',
                'max:10',
                Rule::unique('master_kursus', 'kode_mk')->ignore($this->route('id_mk'), 'id_mk'),
            ],

            // Nama kursus wajib diisi, bertipe string, maksimal 100 karakter
            'nama_mk' => ['required', 'string', 'max:100'],

            // Deskripsi bersifat opsional (boleh dikosongkan), bertipe string
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
