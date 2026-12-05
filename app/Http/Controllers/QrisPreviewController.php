<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Fase 2C — pratinjau gambar QRIS sekolah (inline, bukan download).
 * Hanya pengguna terautentikasi yang boleh mengakses.
 */
class QrisPreviewController extends Controller
{
    public function __invoke()
    {
        $path = SchoolSetting::getValue(SchoolSetting::QRIS_IMAGE_PATH);

        abort_unless($path !== null, 404, 'Gambar QRIS belum diunggah.');

        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404, 'File QRIS tidak ditemukan.');

        $mime = $disk->mimeType($path) ?: 'image/png';

        return response($disk->get($path), 200, [
            'Content-Type'        => $mime,
            'Content-Disposition' => 'inline',
            'Cache-Control'       => 'private, max-age=300',
        ]);
    }
}
