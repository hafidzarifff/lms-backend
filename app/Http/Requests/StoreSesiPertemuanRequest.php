<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSesiPertemuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_jadwal' => ['required', 'uuid', 'exists:jadwal_kursus,id_jadwal'],
            'pertemuan_ke' => ['required', 'integer', 'min:1'],
            'judul_sesi' => ['required', 'string', 'max:100'],
            'tanggal_pelaksanaan' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_berakhir' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'metode_pertemuan' => ['required', 'in:synchronous,asynchronous'],
            'link_kelas_daring' => ['required_if:metode_pertemuan,synchronous', 'nullable', 'url'],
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
            'id_jadwal.required' => 'ID Jadwal wajib diisi.',
            'id_jadwal.uuid'     => 'Format ID Jadwal tidak valid.',
            'id_jadwal.exists'   => 'Jadwal yang dipilih tidak ditemukan.',

            'pertemuan_ke.required' => 'Pertemuan ke- wajib diisi.',
            'pertemuan_ke.integer'  => 'Pertemuan ke- harus berupa angka.',
            'pertemuan_ke.min'      => 'Pertemuan ke- minimal bernilai 1.',

            'judul_sesi.required' => 'Judul sesi wajib diisi.',
            'judul_sesi.string'   => 'Judul sesi harus berupa teks.',
            'judul_sesi.max'      => 'Judul sesi maksimal 100 karakter.',

            'tanggal_pelaksanaan.required'       => 'Tanggal pelaksanaan wajib diisi.',
            'tanggal_pelaksanaan.date'           => 'Format tanggal pelaksanaan tidak valid.',
            'tanggal_pelaksanaan.after_or_equal' => 'Tanggal pelaksanaan tidak boleh di masa lalu.',

            'jam_mulai.required'     => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format'  => 'Format jam mulai tidak valid. Gunakan format HH:mm.',

            'jam_berakhir.required'    => 'Jam berakhir wajib diisi.',
            'jam_berakhir.date_format' => 'Format jam berakhir tidak valid. Gunakan format HH:mm.',
            'jam_berakhir.after'       => 'Jam berakhir harus setelah jam mulai.',

            'metode_pertemuan.required' => 'Metode pertemuan wajib dipilih.',
            'metode_pertemuan.in'       => 'Metode pertemuan harus synchronous atau asynchronous.',

            'link_kelas_daring.required_if' => 'Link kelas daring wajib diisi untuk metode synchronous.',
            'link_kelas_daring.url'         => 'Format link kelas daring tidak valid.',
        ];
    }
}
