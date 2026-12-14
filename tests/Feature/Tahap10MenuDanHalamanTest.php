<?php

/*
 * Tahap 10: Menu Website dan Halaman Dinamis, dari panel admin sampai halaman depan.
 */

use App\Enums\UserRole;
use App\Filament\Resources\DynamicPages\Pages\CreateDynamicPage;
use App\Filament\Resources\DynamicPages\Pages\EditDynamicPage;
use App\Filament\Resources\DynamicPages\Pages\ListDynamicPages;
use App\Filament\Resources\WebsiteMenus\Pages\ListWebsiteMenus;
use App\Models\DynamicPage;
use App\Models\Menu;
use App\Models\User;
use Filament\Facades\Filament;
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

function buka($test, string $url)
{
    app()->forgetScopedInstances(); // menu dan pengaturan disimpan per permintaan

    return $test->get($url);
}

function menuBaru(array $isi): Menu
{
    return Menu::create($isi + ['position' => 'website', 'status' => true, 'order' => 50]);
}

// ======================= MENU WEBSITE =======================

it('menampilkan menu aktif berurutan beserta submenunya, dan menyembunyikan yang nonaktif', function () {
    $induk = menuBaru(['name' => 'Induk Uji', 'link' => '#', 'order' => 90]);
    menuBaru(['name' => 'Anak Pertama Uji', 'link' => '/profil/anak-pertama', 'parent_id' => $induk->id, 'order' => 1]);
    menuBaru(['name' => 'Anak Kedua Uji', 'link' => '/profil/anak-kedua', 'parent_id' => $induk->id, 'order' => 2]);
    menuBaru(['name' => 'Menu Nonaktif Uji', 'link' => '/nonaktif', 'status' => false]);
    menuBaru(['name' => 'Induk Kosong Uji', 'link' => '#']);
    menuBaru(['name' => 'Tautan Luar Uji', 'link' => 'https://contoh.test/luar', 'order' => 95]);

    $html = buka($this, '/')->assertOk()->getContent();

    expect($html)->toContain('Induk Uji')->toContain('Anak Pertama Uji')->toContain('Anak Kedua Uji')
        ->toContain('https://contoh.test/luar')
        ->not->toContain('Menu Nonaktif Uji')
        ->not->toContain('Induk Kosong Uji');
    expect(strpos($html, 'Anak Pertama Uji'))->toBeLessThan(strpos($html, 'Anak Kedua Uji'));
    // Menu induk bertautan "#" memakai tautan anak pertamanya.
    expect(\App\Support\Halaman::navigasi())->toContain(['Induk Uji', url('/profil/anak-pertama'), false, [['Anak Pertama Uji', url('/profil/anak-pertama')], ['Anak Kedua Uji', url('/profil/anak-kedua')]]]);
});

it('menambah menu utama dan submenu dari admin', function () {
    Livewire::test(ListWebsiteMenus::class)
        ->callAction('create', ['name' => 'Menu Baru Admin', 'link' => '#', 'order' => 99, 'status' => true])
        ->assertHasNoActionErrors();
    $induk = Menu::where('name', 'Menu Baru Admin')->first();
    expect($induk->position)->toBe('website')->and($induk->parent_id)->toBeNull();

    Livewire::withQueryParams(['parent_id' => $induk->id])->test(ListWebsiteMenus::class)
        ->callAction('create', ['name' => 'Submenu Baru Admin', 'link' => '/profil/submenu-baru', 'order' => 1, 'status' => true])
        ->assertHasNoActionErrors();
    expect(Menu::where('name', 'Submenu Baru Admin')->value('parent_id'))->toBe($induk->id);

    buka($this, '/')->assertSee('Menu Baru Admin')->assertSee('Submenu Baru Admin');
});

it('hanya menampilkan submenu dari induk yang dipilih di tabel admin', function () {
    $induk = menuBaru(['name' => 'Induk Tabel', 'link' => '#']);
    $anak = menuBaru(['name' => 'Anak Tabel', 'link' => '/x', 'parent_id' => $induk->id]);

    Livewire::test(ListWebsiteMenus::class)->assertCanSeeTableRecords([$induk])->assertCanNotSeeTableRecords([$anak]);
    Livewire::withQueryParams(['parent_id' => $induk->id])->test(ListWebsiteMenus::class)
        ->assertCanSeeTableRecords([$anak])->assertCanNotSeeTableRecords([$induk]);
});

it('mengubah urutan dan menonaktifkan menu dari admin', function () {
    $a = menuBaru(['name' => 'Urutan A Uji', 'link' => '/a', 'order' => 91]);
    $b = menuBaru(['name' => 'Urutan B Uji', 'link' => '/b', 'order' => 92]);

    Livewire::test(ListWebsiteMenus::class)->callTableAction('edit', $b, ['order' => 1])->assertHasNoTableActionErrors();
    $html = buka($this, '/')->getContent();
    expect(strpos($html, 'Urutan B Uji'))->toBeLessThan(strpos($html, 'Urutan A Uji'));

    Livewire::test(ListWebsiteMenus::class)->callTableAction('edit', $a, ['status' => false])->assertHasNoTableActionErrors();
    buka($this, '/')->assertDontSee('Urutan A Uji');
});

it('mengarahkan tombol Atur Halaman ke halaman yang ada atau ke pemilih templat', function () {
    $tanpa = menuBaru(['name' => 'Tanpa Halaman', 'link' => '/profil/tanpa-halaman']);
    $dengan = Menu::where('link', '/profil/sejarah')->first();
    $halaman = DynamicPage::where('menu_id', $dengan->id)->first() ?? DynamicPage::where('slug', 'sejarah')->first();

    Livewire::test(ListWebsiteMenus::class)
        ->assertTableActionHasUrl('manage_page', route('filament.admin.resources.dynamic-pages.select-template', ['menu_id' => $tanpa->id, 'menu_name' => $tanpa->name]), record: $tanpa)
        ->assertTableActionHasUrl('submenu', ListWebsiteMenus::getUrl(['parent_id' => $tanpa->id]), record: $tanpa);

    if ($halaman->menu_id === $dengan->id) {
        $induk = Menu::find($dengan->parent_id);
        Livewire::withQueryParams(['parent_id' => $induk?->id])->test(ListWebsiteMenus::class)
            ->assertTableActionHasUrl('manage_page', route('filament.admin.resources.dynamic-pages.edit', ['record' => $halaman->id]), record: $dengan);
    }
});

it('menghapus menu tanpa menghapus halamannya', function () {
    $menu = menuBaru(['name' => 'Menu Dihapus', 'link' => '/profil/dihapus']);
    $page = DynamicPage::create(['menu_id' => $menu->id, 'slug' => 'dihapus', 'title' => 'Halaman Tetap Ada', 'template' => 'penjelasan_1', 'content' => ['isi_konten' => '<p>Isi tetap</p>'], 'published' => true]);

    Livewire::test(ListWebsiteMenus::class)->callTableAction('delete', $menu);

    expect(Menu::find($menu->id))->toBeNull()->and($page->fresh()->menu_id)->toBeNull();
    buka($this, '/halaman/dihapus')->assertOk()->assertSee('Isi tetap');
    buka($this, '/')->assertDontSee('Menu Dihapus');
});

// ======================= HALAMAN DINAMIS: ALUR ADMIN =======================

it('membuka pemilih menu dan pemilih templat', function () {
    $menu = menuBaru(['name' => 'Menu Pilih Templat', 'link' => '/profil/pilih-templat']);

    $this->get('/site-admin/dynamic-pages')->assertOk()->assertSee('Menu Pilih Templat');
    $res = $this->get('/site-admin/dynamic-pages/select-template?menu_id=' . $menu->id)->assertOk();
    foreach (DynamicPage::templates() as $kunci => $label) {
        $res->assertSee($kunci, false);
    }
});

it('mengalihkan pemilih templat ke halaman ubah bila menu sudah punya halaman', function () {
    $menu = Menu::where('link', '/profil/sejarah')->first();
    $page = \App\Services\DynamicPageLinker::resolveForMenu($menu);

    $this->get('/site-admin/dynamic-pages/select-template?menu_id=' . $menu->id)
        ->assertRedirectContains('/site-admin/dynamic-pages/' . $page->id . '/edit');
});

it('membuat halaman dari menu tanpa mengubah alamat menu', function () {
    $menu = menuBaru(['name' => 'Program Kerja', 'link' => '/profil/program-kerja']);

    Livewire::withQueryParams(['template' => 'penjelasan_1', 'title' => 'Program Kerja', 'slug' => 'program-kerja', 'menu_id' => $menu->id])
        ->test(CreateDynamicPage::class)
        ->assertSchemaStateSet(['public_url' => '/profil/program-kerja'])
        ->fillForm(['content.judul' => 'Rencana 2027', 'content.isi_konten' => '<p>Isi program kerja uji</p>', 'published' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = DynamicPage::where('menu_id', $menu->id)->first();
    expect($page)->not->toBeNull()->and($menu->fresh()->link)->toBe('/profil/program-kerja');
    buka($this, '/profil/program-kerja')->assertOk()->assertSee('Rencana 2027')->assertSee('Isi program kerja uji', false);
});

it('membuat halaman modul untuk menu bertautan rute tetap tanpa memindahkan alamatnya', function () {
    $menu = Menu::where('link', '/kontak')->first();
    DynamicPage::where('menu_id', $menu->id)->orWhere('slug', 'kontak')->delete();

    Livewire::withQueryParams(['template' => 'modul_kontak', 'title' => 'Hubungi Kami', 'slug' => 'kontak', 'menu_id' => $menu->id])
        ->test(CreateDynamicPage::class)
        ->fillForm(['published' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    expect($menu->fresh()->link)->toBe('/kontak');
    buka($this, '/kontak')->assertOk()->assertSee('Hubungi Kami');
});

it('mengubah alamat halaman lewat kolom URL Halaman', function () {
    $menu = menuBaru(['name' => 'Struktur Baru', 'link' => '/profil/struktur-lama']);
    $page = DynamicPage::create(['menu_id' => $menu->id, 'slug' => 'struktur-lama', 'title' => 'Struktur', 'template' => 'penjelasan_1', 'content' => ['isi_konten' => '<p>Isi struktur</p>'], 'published' => true]);

    Livewire::test(EditDynamicPage::class, ['record' => $page->getRouteKey()])
        ->assertSchemaStateSet(['public_url' => '/profil/struktur-lama'])
        ->fillForm(['public_url' => '/profil/struktur-baru'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($menu->fresh()->link)->toBe('/profil/struktur-baru');
    buka($this, '/profil/struktur-baru')->assertOk()->assertSee('Isi struktur', false);
});

it('menautkan halaman lama yang hanya ditemukan lewat alamat menu saat disimpan', function () {
    $menu = menuBaru(['name' => 'Tugas Pokok', 'link' => '/profil/tugas-pokok']);
    $page = DynamicPage::create(['slug' => 'tugas-pokok', 'title' => 'Tugas Pokok', 'template' => 'penjelasan_1', 'content' => ['isi_konten' => '<p>Tupoksi</p>'], 'published' => true]);

    buka($this, '/profil/tugas-pokok')->assertOk()->assertSee('Tupoksi');
    $this->get('/site-admin/dynamic-pages/select-template?menu_id=' . $menu->id)->assertRedirectContains('link_menu_id=' . $menu->id);

    Livewire::withQueryParams(['link_menu_id' => $menu->id])->test(EditDynamicPage::class, ['record' => $page->getRouteKey()])
        ->call('save')->assertHasNoFormErrors();
    expect($page->fresh()->menu_id)->toBe($menu->id);
});

it('menyembunyikan halaman yang tidak diterbitkan dan menghapus halaman dari admin', function () {
    $page = DynamicPage::create(['slug' => 'draf-uji', 'title' => 'Draf Uji', 'template' => 'penjelasan_1', 'content' => ['isi_konten' => '<p>Draf</p>'], 'published' => false]);
    buka($this, '/halaman/draf-uji')->assertNotFound();

    Livewire::test(EditDynamicPage::class, ['record' => $page->getRouteKey()])->fillForm(['published' => true])->call('save')->assertHasNoFormErrors();
    buka($this, '/halaman/draf-uji')->assertOk();

    Livewire::test(ListDynamicPages::class)->callTableAction('delete', $page);
    expect(DynamicPage::find($page->id))->toBeNull();
    buka($this, '/halaman/draf-uji')->assertNotFound();
});

// ======================= HALAMAN DINAMIS: SETIAP TEMPLAT =======================

it('menampilkan setiap templat isi dengan isinya', function () {
    $foto = fn ($p) => tap($p, fn () => Storage::disk('public')->put($p, 'x'));
    $isi = [
        'penjelasan_1' => [['judul' => 'Judul P1', 'isi_konten' => '<p>Konten P1</p>'], ['Judul P1', 'Konten P1']],
        'penjelasan_2' => [['box_1_title' => 'Kotak Satu', 'box_1_content' => '<p>Isi K1</p>', 'box_2_title' => 'Kotak Dua', 'box_2_content' => '<p>Isi K2</p>'], ['Kotak Satu', 'Isi K2']],
        'aparatur' => [['main_leader' => ['name' => 'Camat Uji', 'position' => 'Camat'], 'aparaturs' => [['name' => 'Sekcam Uji', 'position' => 'Sekretaris']]], ['Camat Uji', 'Sekcam Uji']],
        'profil_pimpinan' => [['leaders' => [['name' => 'Pimpinan Uji', 'label' => 'Periode 2020', 'quote' => 'Kutipan pimpinan', 'histories' => [['year_start' => '2020', 'position' => 'Camat', 'institution' => 'Long Bagun']]]]], ['Pimpinan Uji', 'Kutipan pimpinan']],
        'gambar_1' => [['image' => $foto('halaman/gambar.jpg'), 'caption' => 'Keterangan gambar uji'], ['Keterangan gambar uji', 'halaman/gambar.jpg']],
        'galeri' => [['images' => [['image' => $foto('halaman/galeri.jpg'), 'caption' => 'Foto galeri uji']]], ['Foto galeri uji', 'halaman/galeri.jpg']],
        'dokumen_grid' => [['mode' => 'manual', 'documents' => [['name' => 'Dokumen Grid Uji', 'date' => '2026', 'file_url' => $foto('halaman/dok.pdf')]]], ['Dokumen Grid Uji', 'halaman/dok.pdf']],
        'dokumen_list' => [['mode' => 'manual', 'documents' => [['name' => 'Dokumen List Uji', 'date' => '2026', 'file_url' => $foto('halaman/dok2.pdf')]]], ['Dokumen List Uji', 'halaman/dok2.pdf']],
        'tabel' => [['mode' => 'manual', 'documents' => [['name' => 'Baris Tabel Uji', 'date' => '2026', 'description' => 'Keterangan baris']]], ['Baris Tabel Uji', 'Keterangan baris']],
        'blank_editor' => [['isi_konten' => '<h2>Editor Bebas Uji</h2><p>Paragraf bebas</p>', 'media_items' => [['type' => 'image', 'upload' => $foto('halaman/media.jpg'), 'caption' => 'Media uji']]], ['Editor Bebas Uji', 'Media uji']],
    ];
    $templatIsi = collect(DynamicPage::templates())->keys()->reject(fn ($t) => $t === 'berita' || str_starts_with($t, 'modul_'));
    expect($templatIsi->sort()->values()->all())->toBe(collect(array_keys($isi))->sort()->values()->all());

    foreach ($isi as $templat => [$konten, $harus]) {
        DynamicPage::create(['slug' => "uji-{$templat}", 'title' => "Halaman {$templat}", 'template' => $templat, 'content' => $konten, 'published' => true]);
        $res = buka($this, "/halaman/uji-{$templat}");
        expect($res->status())->toBe(200, "Templat {$templat} gagal dibuka");
        foreach ($harus as $teks) {
            expect($res->getContent())->toContain($teks);
        }
    }
});

it('menampilkan pesan bila halaman templat isi masih kosong', function () {
    foreach (['penjelasan_1', 'galeri', 'dokumen_list', 'blank_editor'] as $templat) {
        DynamicPage::create(['slug' => "kosong-{$templat}", 'title' => "Kosong {$templat}", 'template' => $templat, 'content' => [], 'published' => true]);
        expect(buka($this, "/halaman/kosong-{$templat}")->status())->toBe(200, "Templat {$templat} kosong gagal dibuka");
    }
});

it('menjalankan setiap templat modul di alamat menu mana pun', function () {
    $modul = array_merge(['berita'], array_keys(DynamicPage::modul()));
    foreach ($modul as $templat) {
        $alamat = '/info/' . str_replace('_', '-', $templat);
        $menu = menuBaru(['name' => "Menu {$templat}", 'link' => $alamat]);
        DynamicPage::create(['menu_id' => $menu->id, 'slug' => "m-{$templat}", 'title' => "Judul Modul {$templat}", 'template' => $templat, 'content' => ['subtitle' => "Pengantar {$templat}"], 'published' => true]);
    }

    $gagal = [];
    foreach ($modul as $templat) {
        $res = buka($this, '/info/' . str_replace('_', '-', $templat));
        if ($res->status() !== 200 || ! str_contains($res->getContent(), "Judul Modul {$templat}")) {
            $gagal[] = "{$templat} → {$res->status()}";
        }
    }
    expect($gagal)->toBe([]);
});

it('menampilkan jejak menu induk pada halaman submenu', function () {
    $induk = menuBaru(['name' => 'Induk Jejak', 'link' => '#']);
    $anak = menuBaru(['name' => 'Anak Jejak', 'link' => '/profil/anak-jejak', 'parent_id' => $induk->id]);
    DynamicPage::create(['menu_id' => $anak->id, 'slug' => 'anak-jejak', 'title' => 'Halaman Anak Jejak', 'template' => 'penjelasan_1', 'content' => ['isi_konten' => '<p>x</p>'], 'published' => true]);

    $html = buka($this, '/profil/anak-jejak')->assertOk()->getContent();
    expect($html)->toMatch('/class="crumb".*Induk Jejak.*Halaman Anak Jejak/s');
});
