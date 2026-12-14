<?php

/*
 * Tahap 7: semua yang tampil di depan bisa diedit dari panel admin.
 * Setiap tes mengubah data lewat formulir admin yang sebenarnya (Livewire/Filament),
 * lalu membuka halaman depan dan memastikan perubahannya tampil.
 */

use App\Enums\UserRole;
use App\Filament\Resources\Agendas\Pages\ListAgendas;
use App\Filament\Resources\Destinasis\Pages\EditDestinasi;
use App\Filament\Resources\DokumenPubliks\Pages\EditDokumenPublik;
use App\Filament\Resources\DynamicPages\Pages\EditDynamicPage;
use App\Filament\Resources\Galleries\Pages\CreateGallery;
use App\Filament\Resources\Kampungs\Pages\EditKampung;
use App\Filament\Resources\Layanans\Pages\EditLayanan;
use App\Filament\Resources\Pegawais\Pages\EditPegawai;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Sliders\Pages\CreateSlider;
use App\Filament\Resources\Statistiks\Pages\EditStatistik;
use App\Filament\Resources\WebsiteIdentities\Pages\EditWebsiteIdentity;
use App\Filament\Resources\WebsiteMenus\Pages\ListWebsiteMenus;
use App\Models\Agenda;
use App\Models\Aparatur;
use App\Models\Destinasi;
use App\Models\DokumenPublik;
use App\Models\DynamicPage;
use App\Models\Kampung;
use App\Models\Layanan;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Statistik;
use App\Models\User;
use App\Models\WebsiteIdentity;
use App\Support\Situs;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    $admin = User::where('email', 'admin@gmail.com')->first();
    $admin->update(['role' => UserRole::SuperAdmin]);
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/** Buka halaman depan dengan pengaturan dan menu terbaru (keduanya disimpan per permintaan). */
function depan($test, string $url)
{
    app()->forgetScopedInstances();

    return $test->get($url)->assertOk();
}

function simpanForm(string $halaman, $record, array $isi): void
{
    Livewire::test($halaman, ['record' => $record->getRouteKey()])
        ->fillForm($isi)
        ->call('save')
        ->assertHasNoFormErrors();
}

/** Judul bagian yang punya warna aksen (dipisah tanda |); judul kartu dan peta adalah teks biasa. */
const JUDUL_BERAKSEN = ['beranda_layanan_judul', 'beranda_berita_judul', 'beranda_poster_judul', 'beranda_kampung_judul', 'beranda_wisata_judul', 'beranda_sosmed_judul'];

it('mengubah semua judul bagian beranda dari Identitas Website', function () {
    // Bagian Pengumuman bergambar hanya muncul bila ada poster aktif.
    Storage::disk('public')->put('home-announcements/p.jpg', 'x');
    \App\Models\HomeAnnouncement::create(['title' => 'Poster', 'image' => 'home-announcements/p.jpg', 'status' => true, 'order' => 1]);

    $isi = [];
    foreach (array_keys(Situs::TEKS_BERANDA_LABEL) as $i => $kunci) {
        $isi["teks.{$kunci}"] = in_array($kunci, JUDUL_BERAKSEN) ? "Awal{$i}|Aksen{$i}" : "Teks beranda uji {$i}";
    }
    simpanForm(EditWebsiteIdentity::class, WebsiteIdentity::latest('id')->first(), $isi);

    $res = depan($this, '/');
    foreach (array_keys(Situs::TEKS_BERANDA_LABEL) as $i => $kunci) {
        in_array($kunci, JUDUL_BERAKSEN)
            ? $res->assertSee("Awal{$i} <span>Aksen{$i}</span>", false)
            : $res->assertSee("Teks beranda uji {$i}");
    }
});

it('mengganti {jumlah} pada judul kampung dan meng-escape teks admin', function () {
    simpanForm(EditWebsiteIdentity::class, WebsiteIdentity::latest('id')->first(), [
        'teks.beranda_kampung_judul' => 'Ada {jumlah} kampung|<b>tebal</b>',
    ]);

    depan($this, '/')->assertSee('Ada Sebelas kampung <span>&lt;b&gt;tebal&lt;/b&gt;</span>', false);
});

it('mengubah berita dari admin', function () {
    // Berita = tulisan terbit yang bukan kategori Pengumuman (sama seperti SiteController).
    $post = Post::where('type', 'post')->where('status', 1)->where('published_at', '<=', now())
        ->where(fn ($q) => $q->whereNull('category_id')->orWhereHas('category', fn ($c) => $c->where('slug', '!=', 'pengumuman')))
        ->orderByDesc('published_at')->orderByDesc('id')->first(); // yang terbaru, agar ada di halaman 1
    expect($post)->not->toBeNull();
    simpanForm(EditPost::class, $post, ['title' => 'Judul Berita Diubah Admin', 'ringkasan' => 'Ringkasan diubah admin']);

    depan($this, '/berita')->assertSee('Judul Berita Diubah Admin');
    depan($this, '/berita/' . $post->fresh()->slug)->assertSee('Judul Berita Diubah Admin');
});

// Agenda ditambah dan diubah lewat modal di halaman daftar; tanggal + jam digabung menjadi schedule.
it('mengubah agenda dari admin', function () {
    $agenda = Agenda::whereNotNull('schedule')->first();
    Livewire::test(ListAgendas::class)
        ->callTableAction('edit', $agenda, ['caption' => 'Agenda Diubah Admin', 'location' => 'Lokasi Diubah Admin'])
        ->assertHasNoTableActionErrors();

    expect($agenda->fresh()->caption)->toBe('Agenda Diubah Admin')
        ->and($agenda->fresh()->schedule->equalTo($agenda->schedule->startOfMinute()))->toBeTrue();
    depan($this, '/agenda')->assertSee('Agenda Diubah Admin');
});

it('menambah agenda dari admin dengan tanggal dan jam', function () {
    $besok = now()->addDays(3);
    Livewire::test(ListAgendas::class)
        ->callAction('create', ['temp_date' => $besok->toDateString(), 'temp_time' => '09:30', 'caption' => 'Agenda Baru Admin', 'location' => 'Aula Kantor'])
        ->assertHasNoActionErrors();

    $baru = Agenda::where('caption', 'Agenda Baru Admin')->first();
    expect($baru->schedule->format('Y-m-d H:i'))->toBe($besok->toDateString() . ' 09:30');
    depan($this, '/')->assertSee('Agenda Baru Admin');
});

it('membuat slider dari admin', function () {
    Livewire::test(CreateSlider::class)
        ->fillForm(['caption' => 'Slider Dibuat Admin', 'file.path' => UploadedFile::fake()->image('slider.jpg', 1600, 800)])
        ->call('create')
        ->assertHasNoFormErrors();

    depan($this, '/')->assertSee('Slider Dibuat Admin');
});

it('mengubah layanan dari admin', function () {
    $layanan = Layanan::where('status', true)->first();
    simpanForm(EditLayanan::class, $layanan, ['nama' => 'Layanan Diubah Admin', 'waktu' => '3 hari kerja uji', 'biaya' => 'Gratis uji']);

    depan($this, '/layanan')->assertSee('Layanan Diubah Admin');
    depan($this, '/layanan/' . $layanan->fresh()->slug)->assertSee('3 hari kerja uji')->assertSee('Gratis uji');
});

it('mengubah kampung dari admin', function () {
    $kampung = Kampung::where('status', true)->first();
    simpanForm(EditKampung::class, $kampung, ['nama_petinggi' => 'Petinggi Diubah Admin', 'potensi' => 'Potensi diubah admin']);

    depan($this, '/kampung/' . $kampung->slug)->assertSee('Petinggi Diubah Admin')->assertSee('Potensi diubah admin');
    depan($this, '/')->assertSee('Petinggi Diubah Admin');
});

it('mengubah destinasi wisata dari admin', function () {
    $d = Destinasi::where('status', true)->orderBy('urutan')->first();
    simpanForm(EditDestinasi::class, $d, ['nama' => 'Destinasi Diubah Admin', 'cara_mencapai' => 'Cara mencapai diubah admin']);

    depan($this, '/wisata')->assertSee('Destinasi Diubah Admin');
    depan($this, '/wisata/' . $d->fresh()->slug)->assertSee('Cara mencapai diubah admin');
});

it('mengubah angka kunci dari admin', function () {
    $s = Statistik::where('topik', 'kunci')->first();
    simpanForm(EditStatistik::class, $s, ['label' => 'Angka Diubah Admin', 'nilai' => 4321]);

    depan($this, '/')->assertSee('Angka Diubah Admin')->assertSee('4.321');
});

it('mengubah dokumen PPID dari admin', function () {
    $dok = DokumenPublik::where('status', true)->first();
    simpanForm(EditDokumenPublik::class, $dok, ['judul' => 'Dokumen Diubah Admin']);

    depan($this, '/ppid')->assertSee('Dokumen Diubah Admin');
});

it('mengubah aparatur dari admin', function () {
    $a = Aparatur::where('status', true)->orderBy('order')->first();
    simpanForm(EditPegawai::class, $a, ['name' => 'Nama Diubah Admin', 'position' => 'Jabatan Diubah Admin']);

    depan($this, '/profil/struktur-organisasi')->assertSee('Nama Diubah Admin');
    depan($this, '/')->assertSee('Nama Diubah Admin')->assertSee('Jabatan Diubah Admin');
});

it('membuat foto galeri dari admin', function () {
    Livewire::test(CreateGallery::class)
        ->fillForm(['title' => 'Foto Dibuat Admin', 'kegiatan' => 'Kegiatan Dibuat Admin', 'image' => UploadedFile::fake()->image('g.jpg'), 'is_active' => true, 'order' => 1])
        ->call('create')
        ->assertHasNoFormErrors();

    $foto = \App\Models\Gallery::where('title', 'Foto Dibuat Admin')->first();
    // Gambar harus tersimpan di disk public agar situs bisa menampilkannya.
    Storage::disk('public')->assertExists($foto->image);
    depan($this, '/galeri')->assertSee('Kegiatan Dibuat Admin')->assertSee(Situs::berkas($foto->image), false);
});

it('memakai gambar SEO yang diunggah admin untuk pratinjau bagikan berita', function () {
    $post = Post::where('type', 'post')->where('status', 1)->where('published_at', '<=', now())
        ->where(fn ($q) => $q->whereNull('category_id')->orWhereHas('category', fn ($c) => $c->where('slug', '!=', 'pengumuman')))
        ->orderByDesc('published_at')->first();
    simpanForm(EditPost::class, $post, ['seo.meta_image' => UploadedFile::fake()->image('bagikan.jpg', 1200, 630)]);

    $gambar = data_get($post->fresh()->seo, 'meta_image');
    Storage::disk('public')->assertExists($gambar);
    depan($this, '/berita/' . $post->slug)->assertSee('og:image', false)->assertSee(Situs::berkas($gambar), false);
});

it('mengubah menu website dari admin', function () {
    $menu = Menu::where('position', 'website')->where('status', true)->whereNull('parent_id')->where('link', '/kontak')->first()
        ?? Menu::where('position', 'website')->where('status', true)->whereNull('parent_id')->orderBy('order')->first();

    Livewire::test(ListWebsiteMenus::class)
        ->callTableAction('edit', $menu, ['name' => 'Menu Diubah Admin'])
        ->assertHasNoTableActionErrors();

    depan($this, '/')->assertSee('Menu Diubah Admin');
});

it('mengubah judul dan pengantar halaman modul dari admin', function () {
    $page = DynamicPage::where('slug', 'kampung')->first();
    simpanForm(EditDynamicPage::class, $page, ['title' => 'Judul Halaman Diubah Admin', 'hero_badge' => 'Lencana Diubah Admin']);

    depan($this, '/kampung')->assertSee('Judul Halaman Diubah Admin')->assertSee('Lencana Diubah Admin');
});

it('mengubah isi halaman profil dari admin', function () {
    $page = DynamicPage::where('slug', 'sejarah')->first();
    simpanForm(EditDynamicPage::class, $page, ['title' => 'Sejarah Diubah Admin']);

    depan($this, '/profil/sejarah')->assertSee('Sejarah Diubah Admin');
});
