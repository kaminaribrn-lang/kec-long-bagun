<?php

namespace App\Console\Commands;

use App\Models\Gallery;
use App\Models\Menu;
use App\Models\Post;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Sekali jalan setelah deploy: gambar Galeri, gambar SEO berita, dan logo Menu Portal
 * dulu tersimpan di disk bawaan (local, privat) karena kolom unggahnya tidak menyebut disk,
 * sedangkan situs membacanya dari disk public. Perintah ini menyalin berkas tersebut ke public.
 * Berkas asli tidak dihapus; jalankan dengan --dry-run untuk melihat daftarnya dulu.
 */
class PindahkanUnggahanKePublic extends Command
{
    protected $signature = 'media:pindah-ke-public {--dry-run : Hanya tampilkan berkas yang akan disalin}';

    protected $description = 'Salin gambar Galeri, gambar SEO berita, dan logo menu dari disk local ke disk public';

    public function handle(): int
    {
        $jalur = collect()
            ->concat(Gallery::query()->pluck('image'))
            ->concat(Post::query()->whereNotNull('seo')->pluck('seo')->map(fn ($seo) => data_get($seo, 'meta_image')))
            ->concat(Menu::query()->whereNotNull('logo')->pluck('logo'))
            ->filter(fn ($p) => is_string($p) && $p !== '' && ! str_starts_with($p, 'http'))
            ->unique()
            ->values();

        $lokal = Storage::disk('local');
        $publik = Storage::disk('public');
        $disalin = 0;
        $sudahAda = 0;
        $hilang = [];

        foreach ($jalur as $path) {
            if ($publik->exists($path)) {
                $sudahAda++;
                continue;
            }
            if (! $lokal->exists($path)) {
                $hilang[] = $path;
                continue;
            }
            $this->line(($this->option('dry-run') ? '[dry-run] ' : '') . "salin {$path}");
            if (! $this->option('dry-run')) {
                $publik->writeStream($path, $lokal->readStream($path));
            }
            $disalin++;
        }

        $this->info(($this->option('dry-run') ? 'Akan disalin' : 'Disalin') . ": {$disalin}; sudah di public: {$sudahAda}; tidak ditemukan: " . count($hilang));
        foreach ($hilang as $path) {
            $this->warn("tidak ditemukan di disk mana pun: {$path}");
        }

        return self::SUCCESS;
    }
}
