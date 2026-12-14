<?php

namespace App\Http\Controllers;

use App\Models\FileSharing;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membuka atau mengunduh berkas dari modul File Sharing (panel admin).
 * Berkas "Publik" yang aktif boleh dibuka siapa saja yang punya tautannya;
 * berkas "Dibatasi" hanya untuk pengguna panel yang berhak melihatnya (FileSharingPolicy).
 */
class FileSharingController extends Controller
{
    public function lihat(string $kode): Response
    {
        return $this->kirim($kode, false);
    }

    public function unduh(string $kode): Response
    {
        return $this->kirim($kode, true);
    }

    private function kirim(string $kode, bool $unduh): Response
    {
        $berkas = FileSharing::where('share_code', $kode)->where('is_folder', false)->firstOrFail();

        $boleh = ($berkas->is_public && (int) $berkas->status === 1)
            || (bool) auth()->user()?->can('view', $berkas);
        // 404, bukan 403, supaya keberadaan berkas yang dibatasi tidak terungkap.
        abort_unless($boleh, 404);

        // Unggahan baru di disk local; data lama bisa ada di disk public.
        $disk = collect(['local', 'public'])->first(fn ($d) => filled($berkas->file_path) && Storage::disk($d)->exists($berkas->file_path));
        abort_unless($disk, 404);

        $ekstensi = pathinfo($berkas->file_path, PATHINFO_EXTENSION);
        $nama = Str::slug($berkas->title ?: 'berkas') . ($ekstensi ? '.' . $ekstensi : '');

        if ($unduh) {
            $berkas->increment('download_count');

            return Storage::disk($disk)->download($berkas->file_path, $nama);
        }

        return Storage::disk($disk)->response($berkas->file_path, $nama);
    }
}
