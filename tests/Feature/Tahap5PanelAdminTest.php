<?php

/*
 * Tahap 5: panel admin.
 * Setiap halaman admin terbuka untuk super admin, formulir penting bisa disimpan,
 * dan hasilnya langsung terlihat di situs.
 */

use App\Enums\UserRole;
use App\Filament\Resources\BeritaVisualIgs\Pages\CreateBeritaVisualIg;
use App\Filament\Resources\HomeAnnouncements\Pages\CreateHomeAnnouncement;
use App\Filament\Resources\Pengaduans\Pages\ViewPengaduan;
use App\Filament\Resources\PpidRequestResource\Pages\ViewPpidRequest;
use App\Filament\Resources\WebsiteIdentities\Pages\EditWebsiteIdentity;
use App\Models\BeritaVisualIg;
use App\Models\HomeAnnouncement;
use App\Models\Pengaduan;
use App\Models\PpidRequest;
use App\Models\User;
use App\Models\WebsiteIdentity;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    $this->admin = User::where('email', 'admin@gmail.com')->first();
    $this->admin->update(['role' => UserRole::SuperAdmin]);
    $this->actingAs($this->admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    // Satu data contoh untuk modul yang tidak diisi seeder, supaya halaman ubah/lihatnya ikut dibuka.
    HomeAnnouncement::create(['title' => 'Poster', 'image' => 'home-announcements/a.jpg', 'status' => true, 'order' => 1]);
    BeritaVisualIg::create(['title' => 'IG', 'image' => 'berita-visual-ig/a.jpg', 'is_active' => true, 'order' => 1]);
    Pengaduan::create(['kode_laporan' => 'ADM001', 'kategori' => 'Pengaduan warga', 'nama_lengkap' => 'Warga', 'telepon' => '081234567890', 'kampung' => 'X', 'judul_laporan' => 'Uji', 'kronologis' => 'Uji', 'status' => 'baru']);
    PpidRequest::create(['kode_permohonan' => 'PPID-2026-00001', 'nama_lengkap' => 'Pemohon', 'nik' => '6411010101010001', 'alamat' => 'X', 'pekerjaan' => 'X', 'email' => 'p@contoh.test', 'no_telepon' => '0812', 'rincian_informasi' => 'X', 'tujuan_penggunaan' => 'X', 'cara_mendapatkan' => 'X', 'cara_memperoleh' => 'Email', 'status' => 'diajukan']);
});

it('membuka semua halaman admin', function () {
    $panel = Filament::getPanel('admin');
    $alamat = collect([$panel->getUrl()]);
    $dilewati = [];

    foreach ($panel->getPages() as $page) {
        $alamat->push($page::getUrl());
    }

    foreach ($panel->getResources() as $resource) {
        foreach (array_keys($resource::getPages()) as $nama) {
            try {
                $alamat->push($resource::getUrl($nama));
                continue;
            } catch (\Illuminate\Routing\Exceptions\UrlGenerationException) {
                // Halaman ini butuh {record}: pakai data pertama modul tersebut.
            }
            $record = $resource::getModel()::query()->first() ?? isiContoh($resource::getModel());
            $record ? $alamat->push($resource::getUrl($nama, ['record' => $record])) : $dilewati[] = "{$resource}::{$nama}";
        }
    }

    // Halaman tambah Identitas Website langsung mengalihkan bila data sudah ada; diuji terpisah di bawah.
    $alamat = $alamat->reject(fn ($u) => Str::endsWith($u, '/website-identities/create'));

    $gagal = [];
    foreach ($alamat->unique() as $url) {
        $res = $this->get($url);
        // Pengaturan Portal hanya boleh satu: halaman tambahnya sengaja ditolak (403) bila data sudah ada.
        $sengaja = Str::endsWith($url, '/portal-settings/create') && $res->status() === 403;
        if (! $sengaja && ! in_array($res->status(), [200, 302], true)) {
            $gagal[] = "{$url} → {$res->status()} " . Str::limit((string) $res->exception?->getMessage(), 300);
        }
    }

    fwrite(STDERR, "\n  Halaman admin dibuka: {$alamat->unique()->count()}" . ($dilewati ? '; dilewati (tanpa data): ' . implode(', ', $dilewati) : '') . "\n");
    expect($gagal)->toBe([]);
});

it('mengalihkan halaman tambah Identitas Website bila identitas sudah ada', function () {
    $this->get('/site-admin/website-identities/create')->assertRedirect(WebsiteIdentity::count() ? '/site-admin/website-identities' : null);
});

it('menolak pengunjung yang belum masuk', function () {
    auth()->logout();
    $this->get('/site-admin')->assertRedirect('/site-admin/login');
    $this->get('/site-admin/login')->assertOk();
});

it('menyimpan tab Teks Halaman dan footer Jelajahi dari formulir Identitas Website', function () {
    $site = WebsiteIdentity::latest('id')->first();

    Livewire::test(EditWebsiteIdentity::class, ['record' => $site->getRouteKey()])
        ->fillForm([
            'welcome_title' => 'Kecamatan|Long Bagun Uji',
            'teks.nama_kantor' => 'Kantor Dari Formulir',
            'teks.hero_label' => 'Label Dari Formulir',
            'teks.footer_jelajahi' => [['label' => 'Jelajahi Dari Formulir', 'url' => '/data']],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $site->refresh();
    expect(data_get($site->teks, 'nama_kantor'))->toBe('Kantor Dari Formulir')
        ->and(collect(data_get($site->teks, 'footer_jelajahi'))->pluck('label')->all())->toBe(['Jelajahi Dari Formulir']);

    app()->forgetScopedInstances();
    $this->get('/')->assertSee('Label Dari Formulir')->assertSee('Jelajahi Dari Formulir')->assertSee('Kecamatan<em>Long Bagun Uji</em>', false);
    $this->get('/kontak')->assertSee('Kantor Dari Formulir');
});

it('membuat Pengumuman Gambar dari admin lalu tampil di beranda', function () {
    Livewire::test(CreateHomeAnnouncement::class)
        ->fillForm([
            'title' => 'Poster Dari Admin',
            'image' => UploadedFile::fake()->image('poster.jpg', 600, 800),
            'order' => 1,
            'status' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $baru = HomeAnnouncement::where('title', 'Poster Dari Admin')->first();
    expect($baru)->not->toBeNull();
    Storage::disk('public')->assertExists($baru->image);
    $this->get('/')->assertSee('Poster Dari Admin');
});

it('membuat Visual IG dari admin lalu tampil di beranda', function () {
    Livewire::test(CreateBeritaVisualIg::class)
        ->fillForm([
            'title' => 'Visual Dari Admin',
            'image' => UploadedFile::fake()->image('ig.jpg', 600, 600),
            'order' => 1,
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->get('/')->assertSee('Visual Dari Admin');
});

it('menanggapi pengaduan dari admin lalu tanggapannya terlihat pelapor', function () {
    $aduan = Pengaduan::where('kode_laporan', 'ADM001')->first();

    Livewire::test(ViewPengaduan::class, ['record' => $aduan->getRouteKey()])
        ->callAction('update_status', ['status' => 'selesai', 'respon_publik' => 'Sudah diperbaiki petugas.', 'catatan_admin' => 'internal'])
        ->assertHasNoActionErrors();

    expect($aduan->fresh()->status)->toBe('selesai');
    auth()->logout();
    $this->post('/layanan/pengaduan/status', ['kode' => 'ADM001', 'kontak' => '081234567890'])
        ->assertSee('Selesai')->assertSee('Sudah diperbaiki petugas.')->assertDontSee('internal</', false);
});

it('menanggapi permohonan PPID dari admin lalu tanggapannya terlihat pemohon', function () {
    $mohon = PpidRequest::first();

    Livewire::test(ViewPpidRequest::class, ['record' => $mohon->getRouteKey()])
        ->callAction('update_status', ['status' => 'disetujui', 'respon_admin' => 'Salinan dikirim ke email Anda.'])
        ->assertHasNoActionErrors();

    expect($mohon->fresh()->status)->toBe('disetujui');
    auth()->logout();
    $this->post('/ppid/status', ['kode' => 'PPID-2026-00001', 'email' => 'p@contoh.test'])
        ->assertSee('Disetujui')->assertSee('Salinan dikirim ke email Anda.');
});
