<?php

namespace App\Http\Controllers;

use App\Models\TemplateSertifikat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class TemplateSertifikatController extends Controller
{
    /**
     * Get semua template sertifikat
     */
    public function index(Request $request)
    {
        $query = TemplateSertifikat::query();

        // Filter by status aktif
        if ($request->has('aktif')) {
            if ($request->aktif === 'true') {
                $query->aktif();
            }
        }

        $templates = $query->orderBy('nama_template')->get();

        return response()->json([
            'status' => 'success',
            'data' => $templates
        ]);
    }

    /**
     * Get template aktif saja
     */
    public function getAktif()
    {
        $templates = TemplateSertifikat::aktif()
            ->orderBy('nama_template')
            ->get()
            ->map(function ($t) {
                $arr = $t->toArray();
                $arr['background_url'] = $t->file_background
                    ? rtrim(env('APP_URL'), '/') . '/storage/' . $t->file_background
                    : null;
                return $arr;
            });

        return response()->json([
            'status' => 'success',
            'data' => $templates
        ]);
    }

    /**
     * Get detail template
     */
    public function show($id_template)
    {
        $template = TemplateSertifikat::find($id_template);

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak ditemukan'
            ], 404);
        }

        $data = $template->toArray();
        $data['background_url'] = $template->file_background
            ? rtrim(env('APP_URL'), '/') . '/storage/' . $template->file_background
            : null;

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }

    /**
     * Create template baru dengan upload background
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nama_template' => 'required|string|max:100',
            'tipe_sertifikat' => 'required|in:pelatihan,kelulusan,nilai',
            'file_background' => 'nullable|image|mimes:jpeg,jpg,png|max:5120', // max 5MB
            'is_aktif' => 'nullable',
            'layout_data' => 'nullable|string', // Accept as JSON string from FormData
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $filePath = null;

            // Upload file background jika ada
            if ($request->hasFile('file_background')) {
                $file = $request->file('file_background');
                $fileName = 'templates/sertifikat/' . Str::uuid() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('', $fileName, 'public');
            }

            // Handle layout_data jika dikirim sebagai string JSON
            $layoutData = $request->layout_data;
            if (is_string($layoutData) && !empty($layoutData)) {
                $decoded = json_decode($layoutData, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $layoutData = $decoded;
                }
            }

            $isAktif = filter_var($request->is_aktif ?? true, FILTER_VALIDATE_BOOLEAN);
            if ($isAktif) {
                TemplateSertifikat::where('tipe_sertifikat', $request->tipe_sertifikat)->update(['is_aktif' => false]);
            }

            $template = TemplateSertifikat::create([
                'id_template' => Str::uuid(),
                'nama_template' => $request->nama_template,
                'tipe_sertifikat' => $request->tipe_sertifikat,
                'file_background' => $filePath,
                'is_aktif' => $isAktif,
                'layout_data' => $layoutData,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Template sertifikat berhasil dibuat',
                'data' => $template
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal membuat template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update template
     */
    public function update(Request $request, $id_template)
    {
        $template = TemplateSertifikat::find($id_template);

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nama_template' => 'nullable|string|max:100',
            'tipe_sertifikat' => 'nullable|in:pelatihan,kelulusan,nilai',
            'is_aktif' => 'nullable',
            'layout_data' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $updateData = [];

        if ($request->has('nama_template')) {
            $updateData['nama_template'] = $request->nama_template;
        }

        if ($request->has('tipe_sertifikat')) {
            $updateData['tipe_sertifikat'] = $request->tipe_sertifikat;
        }

        if ($request->has('is_aktif')) {
            $isAktif = filter_var($request->is_aktif, FILTER_VALIDATE_BOOLEAN);
            $updateData['is_aktif'] = $isAktif;
            if ($isAktif) {
                $tipe = $request->tipe_sertifikat ?? $template->tipe_sertifikat;
                TemplateSertifikat::where('tipe_sertifikat', $tipe)
                    ->where('id_template', '!=', $id_template)
                    ->update(['is_aktif' => false]);
            }
        }

        if ($request->has('layout_data')) {
            $layoutData = $request->layout_data;
            // Handle jika dikirim sebagai string JSON
            if (is_string($layoutData) && !empty($layoutData)) {
                $decoded = json_decode($layoutData, true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $layoutData = $decoded;
                }
            }
            $updateData['layout_data'] = $layoutData;
        }

        $template->update($updateData);

        return response()->json([
            'status' => 'success',
            'message' => 'Template berhasil diupdate',
            'data' => $template
        ]);
    }

    /**
     * Upload/Update file background template
     */
    public function uploadBackground(Request $request, $id_template)
    {
        $template = TemplateSertifikat::find($id_template);

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'file_background' => 'required|image|mimes:jpeg,jpg,png|max:5120', // max 5MB
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Hapus file lama jika ada
            if ($template->file_background) {
                Storage::disk('public')->delete($template->file_background);
            }

            // Upload file baru
            $file = $request->file('file_background');
            $fileName = 'templates/sertifikat/' . Str::uuid() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('', $fileName, 'public');

            $template->update([
                'file_background' => $filePath
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Background template berhasil diupload',
                'data' => $template
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal upload background: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete template (soft delete)
     */
    public function destroy($id_template)
    {
        $template = TemplateSertifikat::find($id_template);

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak ditemukan'
            ], 404);
        }

        // Hapus file background jika ada
        if ($template->file_background) {
            Storage::disk('public')->delete($template->file_background);
        }

        $template->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Template berhasil dihapus'
        ]);
    }

    /**
     * Toggle status aktif template
     */
    public function toggleAktif($id_template)
    {
        $template = TemplateSertifikat::find($id_template);

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak ditemukan'
            ], 404);
        }

        $newStatus = !$template->is_aktif;
        
        if ($newStatus) {
            TemplateSertifikat::where('tipe_sertifikat', $template->tipe_sertifikat)
                ->where('id_template', '!=', $id_template)
                ->update(['is_aktif' => false]);
        }

        $template->update([
            'is_aktif' => $newStatus
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Status aktif berhasil diubah',
            'data' => $template
        ]);
    }

    /**
     * Get URL download background template
     */
    public function downloadBackground($id_template)
    {
        $template = TemplateSertifikat::find($id_template);

        if (!$template) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak ditemukan'
            ], 404);
        }

        if (!$template->file_background) {
            return response()->json([
                'status' => 'error',
                'message' => 'Template tidak memiliki file background'
            ], 404);
        }

        if (!Storage::disk('public')->exists($template->file_background)) {
            return response()->json([
                'status' => 'error',
                'message' => 'File background tidak ditemukan'
            ], 404);
        }

        $path = storage_path('app/public/' . $template->file_background);

        if (!file_exists($path)) {
            return response()->json([
                'status' => 'error',
                'message' => 'File background tidak ditemukan di server'
            ], 404);
        }

        $file = file_get_contents($path);
        $type = mime_content_type($path);
        return response($file, 200)
            ->header('Content-Type', $type)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
            ->header('Cross-Origin-Resource-Policy', 'cross-origin');
    }

    /**
     * Helper: baca manifest galeri logo sponsor global
     */
    private function readLogosManifest(): array
    {
        $manifestPath = 'templates/sertifikat/logos/manifest.json';
        if (!Storage::disk('public')->exists($manifestPath)) {
            return [];
        }

        $raw = Storage::disk('public')->get($manifestPath);
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        // Filter hanya file yang masih ada di disk
        $valid = array_values(array_filter($decoded, function ($item) {
            return !empty($item['file_path']) && Storage::disk('public')->exists($item['file_path']);
        }));

        return $valid;
    }

    /**
     * Helper: simpan manifest galeri logo sponsor global
     */
    private function writeLogosManifest(array $logos): void
    {
        $manifestPath = 'templates/sertifikat/logos/manifest.json';
        Storage::disk('public')->put($manifestPath, json_encode(array_values($logos), JSON_PRETTY_PRINT));
    }

    /**
     * Format item logo dengan URL publik dan URL download CORS
     */
    private function formatLogoItem(array $item, int $index = 0): array
    {
        $baseUrl = rtrim(env('APP_URL', url('/')), '/');
        return [
            'id_logo' => $item['id_logo'],
            'nama_file' => $item['nama_file'] ?? ('Logo ' . ($index + 1)),
            'file_path' => $item['file_path'],
            'url' => $baseUrl . '/storage/' . $item['file_path'],
            'download_url' => $baseUrl . '/api/template-sertifikat/logos/' . $item['id_logo'] . '/download',
            'created_at' => $item['created_at'] ?? null,
        ];
    }

    /**
     * GET /api/template-sertifikat/logos
     * Ambil daftar seluruh logo sponsor global (berlaku untuk 3 sertifikat)
     */
    public function getLogos()
    {
        $logos = $this->readLogosManifest();
        $formatted = array_map(function ($item, $idx) {
            return $this->formatLogoItem($item, $idx);
        }, $logos, array_keys($logos));

        return response()->json([
            'status' => 'success',
            'data' => $formatted,
        ]);
    }

    /**
     * POST /api/template-sertifikat/logos
     * Upload satu atau beberapa gambar logo sponsor (berlaku untuk ketiga sertifikat)
     */
    public function uploadLogo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'files' => 'nullable|array',
            'files.*' => 'image|mimes:jpeg,jpg,png|max:5120',
            'file_logo' => 'nullable|image|mimes:jpeg,jpg,png|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = is_array($request->file('files'))
                ? $request->file('files')
                : [$request->file('files')];
        } elseif ($request->hasFile('file_logo')) {
            $uploadedFiles = [$request->file('file_logo')];
        }

        if (empty($uploadedFiles)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada file gambar yang dipilih',
            ], 422);
        }

        try {
            $logos = $this->readLogosManifest();
            $newItems = [];

            foreach ($uploadedFiles as $file) {
                $idLogo = (string) Str::uuid();
                $originalName = $file->getClientOriginalName();
                $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName);
                $fileName = 'templates/sertifikat/logos/' . $idLogo . '_' . $safeName;
                $filePath = $file->storeAs('', $fileName, 'public');

                $entry = [
                    'id_logo' => $idLogo,
                    'nama_file' => $originalName,
                    'file_path' => $filePath,
                    'created_at' => now()->toIso8601String(),
                ];
                $logos[] = $entry;
                $newItems[] = $entry;
            }

            $this->writeLogosManifest($logos);

            // Sinkronkan elemen logo baru ke layout_data semua template aktif di database
            $allTemplates = TemplateSertifikat::all();
            foreach ($allTemplates as $tmpl) {
                $layout = is_array($tmpl->layout_data) ? $tmpl->layout_data : [];
                $modified = false;

                foreach ($logos as $idx => $logoEntry) {
                    $elId = 'logo_' . $logoEntry['id_logo'];
                    $exists = collect($layout)->contains(function ($el) use ($elId, $logoEntry) {
                        return ($el['id'] ?? '') === $elId || ($el['logoId'] ?? '') === $logoEntry['id_logo'];
                    });

                    if (!$exists) {
                        $formattedLogo = $this->formatLogoItem($logoEntry, $idx);
                        $layout[] = [
                            'id' => $elId,
                            'type' => 'image',
                            'logoId' => $logoEntry['id_logo'],
                            'label' => '[LOGO_' . ($idx + 1) . ']',
                            'namaFile' => $logoEntry['nama_file'],
                            'imageUrl' => $formattedLogo['url'],
                            'downloadUrl' => $formattedLogo['download_url'],
                            'x' => max(80, 920 - ($idx * 125)),
                            'y' => 75,
                            'width' => 110,
                            'height' => 110,
                            'isHidden' => false,
                        ];
                        $modified = true;
                    }
                }

                if ($modified) {
                    $tmpl->update(['layout_data' => $layout]);
                }
            }

            $formattedAll = array_map(function ($item, $idx) {
                return $this->formatLogoItem($item, $idx);
            }, $logos, array_keys($logos));

            return response()->json([
                'status' => 'success',
                'message' => 'Logo berhasil diunggah',
                'data' => $formattedAll,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mengunggah logo: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * DELETE /api/template-sertifikat/logos/{id_logo}
     * Hapus logo sponsor dari galeri dan dari ketiga template sertifikat
     */
    public function deleteLogo($id_logo)
    {
        $logos = $this->readLogosManifest();
        $target = null;
        $remaining = [];

        foreach ($logos as $item) {
            if (($item['id_logo'] ?? '') === $id_logo) {
                $target = $item;
            } else {
                $remaining[] = $item;
            }
        }

        if ($target && !empty($target['file_path'])) {
            Storage::disk('public')->delete($target['file_path']);
        }

        $this->writeLogosManifest($remaining);

        // Hapus elemen logo dari layout_data seluruh template sertifikat
        $allTemplates = TemplateSertifikat::all();
        foreach ($allTemplates as $tmpl) {
            if (!is_array($tmpl->layout_data)) {
                continue;
            }
            $filtered = array_values(array_filter($tmpl->layout_data, function ($el) use ($id_logo) {
                return ($el['id'] ?? '') !== ('logo_' . $id_logo) && ($el['logoId'] ?? '') !== $id_logo;
            }));
            if (count($filtered) !== count($tmpl->layout_data)) {
                $tmpl->update(['layout_data' => $filtered]);
            }
        }

        $formattedRemaining = array_map(function ($item, $idx) {
            return $this->formatLogoItem($item, $idx);
        }, $remaining, array_keys($remaining));

        return response()->json([
            'status' => 'success',
            'message' => 'Logo berhasil dihapus',
            'data' => $formattedRemaining,
        ]);
    }

    /**
     * GET /api/template-sertifikat/logos/{id_logo}/download
     * Endpoint publik dengan header CORS untuk menggambar logo ke HTML5 Canvas / PDF
     */
    public function downloadLogo($id_logo)
    {
        $logos = $this->readLogosManifest();
        $target = collect($logos)->firstWhere('id_logo', $id_logo);

        if (!$target || empty($target['file_path'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Logo tidak ditemukan',
            ], 404);
        }

        $path = storage_path('app/public/' . $target['file_path']);
        if (!file_exists($path)) {
            return response()->json([
                'status' => 'error',
                'message' => 'File logo tidak ditemukan di server',
            ], 404);
        }

        $file = file_get_contents($path);
        $type = mime_content_type($path);
        return response($file, 200)
            ->header('Content-Type', $type)
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization')
            ->header('Cross-Origin-Resource-Policy', 'cross-origin');
    }
}
