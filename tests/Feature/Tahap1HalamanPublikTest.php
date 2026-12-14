<?php

/*
 * Tahap 1: setiap halaman publik terbuka (HTTP 200) dengan data contoh dari seeder,
 * dan tetap terbuka saat database kosong (situs baru dipasang).
 */

use App\Http\Controllers\SiteController;
use App\Models\Destinasi;
use App\Models\DokumenPublik;
use App\Models\DynamicPage;
use App\Models\Kampung;
use App\Models\Layanan;
use App\Models\Post;
use App\Support\Halaman;
use Illuminate\Support\Str;

/** Buka setiap alamat dan kumpulkan yang gagal, supaya semua kegagalan terlihat sekaligus. */
function bukaSemua($test, iterable $alamat): array
{
    $gagal = [];
    foreach ($alamat as $url) {
        $res = $test->get($url);
        if ($res->status() !== 200) {
            $pesan = $res->exception ? ' ' . Str::limit($res->exception->getMessage(), 300) : '';
            $gagal[] = "{$url} → {$res->status()}{$pesan}";
        }
    }

    return $gagal;
}

function konstanta(string $nama): array
{
    return (new ReflectionClassConstant(SiteController::class, $nama))->getValue();
}

describe('dengan data seeder', function () {
    beforeEach(fn () => $this->seed());

    it('membuka semua halaman tetap', function () {
        $alamat = [
            '/', '/kampung', '/layanan', '/layanan/formulir', '/layanan/pengaduan', '/layanan/pengaduan/status',
            '/data', '/wisata', '/wisata/akses', '/berita', '/pengumuman', '/agenda', '/galeri',
            '/ppid', '/ppid/permohonan', '/ppid/status', '/kontak', '/cari?q=kampung', '/cari',
        ];
        expect(bukaSemua($this, $alamat))->toBe([]);
    });

    it('membuka semua tautan menu website', function () {
        $alamat = Halaman::menu()->pluck('link')
            ->filter(fn ($l) => filled($l) && $l !== '#' && ! Str::startsWith($l, 'http'))
            ->unique();
        expect($alamat)->not->toBeEmpty();
        expect(bukaSemua($this, $alamat))->toBe([]);
    });

    it('membuka semua halaman detail', function () {
        $alamat = collect()
            ->concat(Kampung::where('status', true)->pluck('slug')->map(fn ($s) => "/kampung/{$s}"))
            ->concat(Layanan::where('status', true)->pluck('slug')->map(fn ($s) => "/layanan/{$s}"))
            ->concat(Destinasi::where('status', true)->pluck('slug')->map(fn ($s) => "/wisata/{$s}"))
            ->concat(Post::where('type', 'post')->where('status', 1)->with('category')->get()
                ->map(fn ($p) => ($p->category?->slug === 'pengumuman' ? '/pengumuman/' : '/berita/') . $p->slug))
            ->concat(collect(array_keys(konstanta('TOPIK')))->map(fn ($t) => "/data/{$t}"))
            ->concat(collect(DokumenPublik::KATEGORI)->map(fn ($k) => "/ppid/{$k[0]}"))
            ->concat(DynamicPage::where('published', true)->whereNull('menu_id')->pluck('slug')->map(fn ($s) => "/halaman/{$s}"));

        expect($alamat->count())->toBeGreaterThan(20);
        expect(bukaSemua($this, $alamat))->toBe([]);
    });

    it('mengunduh CSV data dan peta situs', function () {
        foreach (array_keys(konstanta('KELOMPOK')) as $k) {
            $this->get("/data/unduh/{$k}.csv")->assertOk();
        }
        $this->get('/sitemap.xml')->assertOk()->assertSee('/ppid/permohonan', false);
    });

    it('memuat agenda sebelumnya lewat JSON', function () {
        $this->getJson('/agenda/sebelumnya?offset=0')->assertOk()->assertJsonStructure(['html', 'offset', 'habis']);
    });

    it('menampilkan 404 untuk alamat yang tidak ada', function () {
        $this->get('/alamat-yang-tidak-pernah-ada')->assertNotFound();
        $this->get('/berita/tidak-ada')->assertNotFound();
        $this->get('/kampung/tidak-ada')->assertNotFound();
    });
});

it('tetap terbuka saat database kosong', function () {
    $alamat = ['/', '/kampung', '/layanan', '/layanan/pengaduan', '/layanan/pengaduan/status', '/data', '/wisata',
        '/berita', '/pengumuman', '/agenda', '/galeri', '/ppid', '/ppid/permohonan', '/ppid/status', '/kontak', '/sitemap.xml'];
    expect(bukaSemua($this, $alamat))->toBe([]);
});
