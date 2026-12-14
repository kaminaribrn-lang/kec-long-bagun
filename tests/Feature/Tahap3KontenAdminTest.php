<?php

/*
 * Tahap 3: konten yang diisi lewat panel admin tampil di situs,
 * dan konten yang dinonaktifkan atau belum terbit tidak tampil.
 */

use App\Models\Agenda;
use App\Models\Aparatur;
use App\Models\BeritaVisualIg;
use App\Models\Destinasi;
use App\Models\DokumenPublik;
use App\Models\DynamicPage;
use App\Models\Gallery;
use App\Models\HomeAnnouncement;
use App\Models\Kampung;
use App\Models\Layanan;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Slider;
use App\Models\Statistik;
use Illuminate\Support\Facades\Storage;

/** Berita seperti dibuat admin: penulisnya pengguna admin dari seeder. */
function buatPost(array $isi): Post
{
    return Post::create($isi + ['user_id' => \App\Models\User::first()->id]);
}

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
});

it('menampilkan Pengumuman Gambar aktif di beranda dan menyembunyikan yang nonaktif', function () {
    Storage::disk('public')->put('home-announcements/aktif.jpg', 'x');
    Storage::disk('public')->put('home-announcements/mati.jpg', 'x');
    HomeAnnouncement::create(['title' => 'Poster Aktif Uji', 'image' => 'home-announcements/aktif.jpg', 'link' => 'https://contoh.test/poster', 'status' => true, 'order' => 1]);
    HomeAnnouncement::create(['title' => 'Poster Mati Uji', 'image' => 'home-announcements/mati.jpg', 'status' => false, 'order' => 2]);
    HomeAnnouncement::create(['title' => 'Poster Tanpa Berkas', 'image' => 'home-announcements/hilang.jpg', 'status' => true, 'order' => 3]);

    $this->get('/')->assertOk()
        ->assertSee('Pengumuman <span>bergambar</span>', false)
        ->assertSee('Poster Aktif Uji')->assertSee('https://contoh.test/poster', false)
        ->assertDontSee('Poster Mati Uji')->assertDontSee('Poster Tanpa Berkas');
});

it('menyembunyikan bagian Pengumuman Gambar bila kosong', function () {
    $this->get('/')->assertOk()->assertDontSee('Pengumuman <span>bergambar</span>', false);
});

it('menampilkan Visual IG aktif di bagian media sosial', function () {
    Storage::disk('public')->put('berita-visual-ig/a.jpg', 'x');
    Storage::disk('public')->put('berita-visual-ig/b.jpg', 'x');
    BeritaVisualIg::create(['title' => 'Visual IG Aktif Uji', 'image' => 'berita-visual-ig/a.jpg', 'link' => 'https://www.instagram.com/p/uji/', 'is_active' => true, 'order' => 1]);
    BeritaVisualIg::create(['title' => 'Visual IG Mati Uji', 'image' => 'berita-visual-ig/b.jpg', 'is_active' => false, 'order' => 2]);

    $this->get('/')->assertOk()
        ->assertSee('class="vig"', false)
        ->assertSee('Visual IG Aktif Uji')->assertSee('https://www.instagram.com/p/uji/', false)
        ->assertDontSee('Visual IG Mati Uji');
});

it('menampilkan berita terbit dan menyembunyikan draf atau terjadwal', function () {
    $berita = PostCategory::where('slug', 'berita')->first();
    buatPost(['title' => 'Berita Terbit Uji', 'slug' => 'berita-terbit-uji', 'content' => '<p>Isi berita uji yang cukup panjang.</p>', 'type' => 'post', 'status' => 1, 'category_id' => $berita?->id, 'published_at' => now()->subHour(), 'tags' => ['Musrenbang 2026', 'kegiatan_desa']]);
    buatPost(['title' => 'Berita Draf Uji', 'slug' => 'berita-draf-uji', 'content' => 'x', 'type' => 'post', 'status' => 0, 'category_id' => $berita?->id, 'published_at' => now()->subHour()]);
    buatPost(['title' => 'Berita Terjadwal Uji', 'slug' => 'berita-terjadwal-uji', 'content' => 'x', 'type' => 'post', 'status' => 1, 'category_id' => $berita?->id, 'published_at' => now()->addDay()]);

    $this->get('/berita')->assertSee('Berita Terbit Uji')->assertDontSee('Berita Draf Uji')->assertDontSee('Berita Terjadwal Uji');
    $this->get('/')->assertSee('Berita Terbit Uji');
    $this->get('/berita/berita-terbit-uji')->assertOk()->assertSee('#Musrenbang 2026');
    $this->get('/berita/berita-draf-uji')->assertNotFound();
});

it('menyaring berita menurut hashtag', function () {
    $berita = PostCategory::where('slug', 'berita')->first();
    buatPost(['title' => 'Bertagar Musrenbang', 'slug' => 'bertagar-musrenbang', 'content' => 'x', 'type' => 'post', 'status' => 1, 'category_id' => $berita?->id, 'published_at' => now()->subHour(), 'tags' => ['Musrenbang 2026']]);
    buatPost(['title' => 'Bertagar Lain', 'slug' => 'bertagar-lain', 'content' => 'x', 'type' => 'post', 'status' => 1, 'category_id' => $berita?->id, 'published_at' => now()->subHour(), 'tags' => ['kegiatan_desa']]);

    $this->get('/berita?tag=' . urlencode('Musrenbang 2026'))->assertOk()
        ->assertSee('Bertagar Musrenbang')->assertDontSee('Bertagar Lain');
    // Garis bawah pada tag tidak boleh dianggap wildcard LIKE.
    $this->get('/berita?tag=kegiatan_desa')->assertSee('Bertagar Lain')->assertDontSee('Bertagar Musrenbang');
    $this->get('/berita?tag=kegiatanXdesa')->assertDontSee('Bertagar Lain');
});

it('memakai gambar SEO berita untuk pratinjau bagikan', function () {
    Storage::disk('public')->put('seo/berita.jpg', 'x');
    $berita = PostCategory::where('slug', 'berita')->first();
    buatPost(['title' => 'Berita SEO Uji', 'slug' => 'berita-seo-uji', 'content' => 'x', 'type' => 'post', 'status' => 1, 'category_id' => $berita?->id, 'published_at' => now()->subHour(), 'seo' => ['meta_image' => 'seo/berita.jpg']]);

    $this->get('/berita/berita-seo-uji')->assertSee('seo/berita.jpg', false);
});

it('menampilkan pengumuman aktif dan menyembunyikan yang sudah berakhir', function () {
    $kat = PostCategory::where('slug', 'pengumuman')->first();
    buatPost(['title' => 'Pengumuman Aktif Uji', 'slug' => 'pengumuman-aktif-uji', 'content' => 'x', 'type' => 'post', 'status' => 1, 'category_id' => $kat->id, 'published_at' => now()->subHour()]);
    buatPost(['title' => 'Pengumuman Lewat Uji', 'slug' => 'pengumuman-lewat-uji', 'content' => 'x', 'type' => 'post', 'status' => 1, 'category_id' => $kat->id, 'published_at' => now()->subWeek(), 'berakhir_at' => now()->subDay()]);

    $this->get('/')->assertSee('Pengumuman Aktif Uji')->assertDontSee('Pengumuman Lewat Uji');
    $this->get('/pengumuman')->assertSee('Pengumuman Aktif Uji');
});

it('menampilkan slider, agenda, dan angka kunci di beranda', function () {
    Slider::create(['caption' => 'Slider Uji Beranda', 'status' => 1]);
    Slider::create(['caption' => 'Slider Mati Uji', 'status' => 0]);
    Agenda::create(['caption' => 'Agenda Uji Mendatang', 'schedule' => now()->addDays(2), 'location' => 'Aula Uji']);
    Statistik::where('topik', 'kunci')->first()->update(['label' => 'Angka Kunci Uji']);

    $this->get('/')->assertSee('Slider Uji Beranda')->assertDontSee('Slider Mati Uji')
        ->assertSee('Agenda Uji Mendatang')->assertSee('Angka Kunci Uji');
    $this->get('/agenda')->assertSee('Agenda Uji Mendatang');
});

it('menampilkan perubahan kampung, layanan, dan destinasi', function () {
    $kampung = Kampung::first();
    $kampung->update(['nama_petinggi' => 'Petinggi Uji']);
    $layanan = Layanan::first();
    $layanan->update(['nama' => 'Layanan Uji Coba', 'tampil_beranda' => true]);
    $mati = Layanan::where('id', '!=', $layanan->id)->first();
    $mati->update(['nama' => 'Layanan Nonaktif Uji', 'status' => false]);
    Destinasi::first()->update(['nama' => 'Destinasi Uji Coba']);

    $this->get("/kampung/{$kampung->slug}")->assertSee('Petinggi Uji');
    $this->get('/layanan')->assertSee('Layanan Uji Coba')->assertDontSee('Layanan Nonaktif Uji');
    $this->get("/layanan/{$mati->slug}")->assertNotFound();
    $this->get('/wisata')->assertSee('Destinasi Uji Coba');
});

it('menampilkan galeri aktif saja', function () {
    Storage::disk('public')->put('galeri/a.jpg', 'x');
    Gallery::create(['title' => 'Foto Galeri Uji', 'image' => 'galeri/a.jpg', 'is_active' => true, 'kegiatan' => 'Kegiatan Uji']);
    Gallery::create(['title' => 'Foto Galeri Mati', 'image' => 'galeri/a.jpg', 'is_active' => false]);

    $this->get('/galeri')->assertSee('Kegiatan Uji')->assertSee('Foto Galeri Uji')->assertDontSee('Foto Galeri Mati');
});

it('menampilkan dokumen PPID aktif dan menyaringnya', function () {
    DokumenPublik::create(['judul' => 'Dokumen Uji Berkala', 'jenis' => 'sop', 'kategori' => array_key_first(DokumenPublik::KATEGORI), 'tahun' => 2026, 'status' => true]);
    DokumenPublik::create(['judul' => 'Dokumen Uji Nonaktif', 'jenis' => 'sop', 'kategori' => array_key_first(DokumenPublik::KATEGORI), 'tahun' => 2026, 'status' => false]);

    $this->get('/ppid?tahun=2026&jenis=sop')->assertSee('Dokumen Uji Berkala')->assertDontSee('Dokumen Uji Nonaktif');
});

it('menampilkan aparatur di struktur organisasi', function () {
    Aparatur::create(['name' => 'Pejabat Uji', 'position' => 'Sekretaris Uji', 'order' => 99, 'status' => true]);

    $this->get('/profil/struktur-organisasi')->assertOk()->assertSee('Pejabat Uji');
});

it('mengganti judul dan pengantar halaman modul lewat Halaman Dinamis', function () {
    DynamicPage::where('slug', 'kampung')->first()->update(['title' => 'Judul Modul Uji', 'content' => ['subtitle' => 'Pengantar modul uji'], 'hero_badge' => 'Lencana Uji']);

    $this->get('/kampung')->assertSee('Judul Modul Uji')->assertSee('Pengantar modul uji')->assertSee('Lencana Uji');
});

it('menyembunyikan halaman dinamis yang belum terbit', function () {
    DynamicPage::where('slug', 'sejarah')->first()->update(['published' => false]);

    $this->get('/profil/sejarah')->assertNotFound();
});
