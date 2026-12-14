<?php

/*
 * Tahap 2: isian Identitas Website (termasuk tab "Teks Halaman") benar-benar mengubah situs,
 * dan teks bawaan tetap tampil selama isian dikosongkan.
 */

use App\Models\WebsiteIdentity;
use App\Support\Situs;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed();
    $this->site = WebsiteIdentity::latest('id')->first();
});

function aturSitus(array $isi): void
{
    WebsiteIdentity::latest('id')->first()->update($isi);
    // Situs::pengaturan() disimpan per permintaan (scoped); di tes beberapa permintaan berbagi satu container.
    app()->forgetScopedInstances();
}

it('memakai teks bawaan bila tab Teks Halaman kosong', function () {
    aturSitus(['teks' => null]);

    $this->get('/')->assertOk()
        ->assertSee(Situs::TEKS_BAWAAN['hero_label'])
        ->assertSee(Situs::TEKS_BAWAAN['alamat_singkat'])
        ->assertSee(Situs::TEKS_BAWAAN['kode_wilayah']);
    $this->get('/kontak')->assertSee(Situs::TEKS_BAWAAN['nama_kantor']);
});

it('menerapkan isian tab Teks Halaman di seluruh situs', function () {
    aturSitus(['teks' => [
        'nama_kantor' => 'Kantor Uji Coba',
        'nama_kabupaten' => 'Kabupaten Uji',
        'kode_pos' => '99999',
        'kode_wilayah' => '99.99.99',
        'zona_waktu' => 'Zona Uji',
        'alamat_singkat' => 'Alamat singkat uji',
        'hero_label' => 'Label hero uji',
        'hero_sumber_data' => 'Sumber data uji',
        'wa_label' => 'Label WA uji',
        'wa_sapaan' => 'Sapaan WA uji',
        'lapor_label' => 'Lapor uji',
        'lapor_url' => 'https://lapor.contoh.test/',
        'data_rujukan_label' => 'Rujukan uji',
        'data_rujukan_url' => 'https://bps.contoh.test/',
    ]]);

    $this->get('/')->assertOk()
        ->assertSee('Label hero uji')->assertSee('Sumber data uji')
        ->assertSee('Alamat singkat uji')->assertSee('99.99.99')->assertSee('Kabupaten Uji');
    $this->get('/kontak')->assertSee('Kantor Uji Coba')->assertSee('99999');
    $this->get('/profil/geografi')->assertSee('99.99.99')->assertSee('Zona Uji');
    $this->get('/layanan/pengaduan')->assertSee('https://lapor.contoh.test/', false)->assertSee('Lapor uji');
    $this->get('/data')->assertSee('https://bps.contoh.test/', false)->assertSee('Rujukan uji');
});

it('memecah judul besar beranda pada spasi pertama atau tanda |', function () {
    aturSitus(['welcome_title' => 'Selamat Datang di Long Bagun']);
    $this->get('/')->assertSee('Selamat<em>Datang di Long Bagun</em>', false);

    aturSitus(['welcome_title' => 'Kecamatan Long|Bagun Hebat']);
    $this->get('/')->assertSee('Kecamatan Long<em>Bagun Hebat</em>', false);
});

it('menampilkan kalimat pengantar dan kredit foto latar', function () {
    Storage::fake('public');
    Storage::disk('public')->put('hero/latar.jpg', 'x');
    aturSitus(['welcome_subtitle' => 'Pengantar uji beranda', 'hero_image' => 'hero/latar.jpg', 'hero_image_kredit' => 'Fotografer Uji']);

    $this->get('/')->assertSee('Pengantar uji beranda')->assertSee('Foto: Fotografer Uji');
});

it('memakai pengaturan SEO bawaan dan ID Google Analytics dari admin', function () {
    Storage::fake('public');
    Storage::disk('public')->put('seo/bagikan.jpg', 'x');
    aturSitus(['seo' => [
        'default_meta_title' => 'Judul SEO Uji',
        'default_meta_description' => 'Deskripsi SEO uji',
        'default_meta_image' => 'seo/bagikan.jpg',
        'google_analytics_id' => 'G-UJI12345',
    ]]);

    $this->get('/')->assertSee('<title>Judul SEO Uji', false)
        ->assertSee('Deskripsi SEO uji')
        ->assertSee('seo/bagikan.jpg', false)
        ->assertSee('G-UJI12345', false);
});

it('menampilkan kolom footer Jelajahi dari admin', function () {
    aturSitus(['teks' => ['footer_jelajahi' => [
        ['label' => 'Tautan Jelajahi Uji', 'url' => '/wisata'],
        ['label' => 'Situs Luar Uji', 'url' => 'https://contoh.test/'],
    ]]]);

    $this->get('/')->assertSee('Tautan Jelajahi Uji')->assertSee('https://contoh.test/', false)
        ->assertDontSee('Sebelas kampung</a>', false);
});

it('menampilkan nama dan keterangan per akun media sosial', function () {
    aturSitus(['social_links' => [
        ['platform' => 'instagram', 'url' => 'https://www.instagram.com/akunuji/', 'nama' => 'Akun IG Uji', 'keterangan' => 'Keterangan IG uji'],
        ['platform' => 'facebook', 'url' => 'https://www.facebook.com/akunuji'],
    ]]);

    $this->get('/')->assertSee('Akun IG Uji')->assertSee('Keterangan IG uji')->assertSee('@akunuji');
});

it('menampilkan kontak kantor dari Identitas Website', function () {
    aturSitus(['phone' => '0541-000111', 'email' => 'kantor@contoh.test', 'whatsapp' => '081234567890']);

    $this->get('/kontak')->assertSee('0541-000111')->assertSee('kantor@contoh.test');
    $this->get('/')->assertSee('wa.me/6281234567890', false);
});
