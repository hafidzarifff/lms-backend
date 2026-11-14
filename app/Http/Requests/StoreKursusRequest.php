<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreKursusRequest extends FormRequest
{
    /**
     * Menentukan apakah user memiliki otorisasi untuk request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk menyimpan data kursus baru.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Kode kursus wajib diisi, bertipe string, maksimal 10 karakter, dan harus unik di tabel master_kursus
            'kode_mk' => ['required', 'string', 'max:10', 'unique:master_kursus,kode_mk'],

            // Nama kursus wajib diisi, bertipe string, maksimal 100 karakter
            'nama_mk' => ['required', 'string', 'max:100'],

            // Deskripsi bersifat opsional (boleh dikosongkan), bertipe string
            'deskripsi' => ['nullable', 'string'],
        ];
    }
}
