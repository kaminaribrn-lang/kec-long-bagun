<?php

/*
 * Tahap 4: formulir warga.
 * Pengaduan → tersimpan, email ke kantor, lalu bisa dicek statusnya dengan kode + nomor kontak.
 * Permohonan PPID → tersimpan dengan status "diajukan", lalu bisa dicek dengan kode + email.
 */

use App\Models\Pengaduan;
use App\Models\PpidRequest;
use App\Models\WebsiteIdentity;

beforeEach(function () {
    $this->seed();
    WebsiteIdentity::latest('id')->first()->update(['email' => 'kantor@contoh.test']);
    app()->forgetScopedInstances();
});

/** Pesan yang terkirim lewat mailer "array" (MAIL_MAILER=array di phpunit.xml). */
function suratTerkirim(): array
{
    return iterator_to_array(app('mailer')->getSymfonyTransport()->messages());
}

// ---------- Pengaduan ----------

it('menyimpan pengaduan dan mengirim email ke kantor', function () {
    $this->post('/layanan/pengaduan', [
        'nama' => 'Warga Uji', 'kampung' => 'Long Bagun Ilir', 'kontak' => '0812 3456 7890',
        'isi' => 'Jalan di depan rumah rusak parah sejak bulan lalu, mohon diperbaiki.',
    ])->assertRedirect()->assertSessionHas('terkirim');

    $aduan = Pengaduan::latest('id')->first();
    expect($aduan)->not->toBeNull()
        ->and($aduan->status)->toBe('baru')
        ->and($aduan->kode_laporan)->toHaveLength(6)
        ->and(session('terkirim'))->toBe($aduan->kode_laporan);

    $surat = suratTerkirim();
    expect($surat)->toHaveCount(1);
    expect($surat[0]->getOriginalMessage()->getTo()[0]->getAddress())->toBe('kantor@contoh.test');
});

it('menolak pengaduan yang tidak lengkap', function () {
    $this->post('/layanan/pengaduan', ['nama' => '', 'kampung' => '', 'kontak' => 'abc', 'isi' => 'pendek'])
        ->assertSessionHasErrors(['nama', 'kampung', 'kontak', 'isi']);
    expect(Pengaduan::count())->toBe(0);
});

it('mengabaikan kiriman bot lewat kolom jebakan', function () {
    $this->post('/layanan/pengaduan', [
        'situs_web' => 'http://spam.test', 'nama' => 'Bot', 'kampung' => 'X', 'kontak' => '081234567890', 'isi' => str_repeat('spam ', 10),
    ])->assertRedirect();
    expect(Pengaduan::count())->toBe(0);
});

it('menampilkan tautan cek status setelah pengaduan terkirim', function () {
    $this->withSession(['terkirim' => 'ABC123'])->get('/layanan/pengaduan')
        ->assertSee('ABC123')->assertSee('/layanan/pengaduan/status?kode=ABC123', false);
});

it('menampilkan status dan tanggapan publik bila kode dan nomor cocok', function () {
    Pengaduan::create([
        'kode_laporan' => 'QWE123', 'kategori' => 'Pengaduan warga', 'nama_lengkap' => 'Warga Uji', 'telepon' => '0812-3456-7890',
        'kampung' => 'Long Bagun Ilir', 'judul_laporan' => 'Jalan rusak', 'kronologis' => 'Jalan rusak parah.',
        'status' => 'diproses', 'respon_publik' => 'Tanggapan publik uji', 'catatan_admin' => 'CATATAN RAHASIA ADMIN', 'handled_at' => now(),
    ]);

    // Kode huruf kecil dan nomor berawalan +62 tetap cocok.
    $this->post('/layanan/pengaduan/status', ['kode' => 'qwe123', 'kontak' => '+62 812 3456 7890'])
        ->assertOk()->assertSee('QWE123')->assertSee('Sedang Diproses')->assertSee('Tanggapan publik uji')
        ->assertDontSee('CATATAN RAHASIA ADMIN')->assertDontSee('Warga Uji');
});

it('tidak membuka pengaduan bila nomor kontak salah', function () {
    Pengaduan::create([
        'kode_laporan' => 'QWE123', 'kategori' => 'Pengaduan warga', 'nama_lengkap' => 'Warga Uji', 'telepon' => '081234567890',
        'kampung' => 'X', 'judul_laporan' => 'Jalan rusak', 'kronologis' => 'Jalan rusak.', 'status' => 'baru', 'respon_publik' => 'Tanggapan publik uji',
    ]);

    $this->post('/layanan/pengaduan/status', ['kode' => 'QWE123', 'kontak' => '089999999999'])
        ->assertOk()->assertSee('Pengaduan tidak ditemukan')->assertDontSee('Tanggapan publik uji');
    $this->post('/layanan/pengaduan/status', ['kode' => 'TIDAKADA', 'kontak' => '081234567890'])
        ->assertSee('Pengaduan tidak ditemukan');
    $this->post('/layanan/pengaduan/status', [])->assertSessionHasErrors(['kode', 'kontak']);
});

it('membatasi percobaan cek status pengaduan', function () {
    for ($i = 0; $i < 20; $i++) {
        $this->post('/layanan/pengaduan/status', ['kode' => 'X', 'kontak' => '0812'])->assertOk();
    }
    $this->post('/layanan/pengaduan/status', ['kode' => 'X', 'kontak' => '0812'])->assertStatus(429);
});

// ---------- Permohonan informasi PPID ----------

function permohonanSah(array $ubah = []): array
{
    return array_merge([
        'nama_lengkap' => 'Pemohon Uji', 'nik' => '6411010101010001', 'alamat' => 'Jl. Uji No. 1, Ujoh Bilang',
        'pekerjaan' => 'Mahasiswa', 'email' => 'Pemohon@Contoh.test', 'no_telepon' => '081234567890',
        'rincian_informasi' => 'Salinan Renja Kecamatan Long Bagun tahun 2026 beserta lampirannya.',
        'tujuan_penggunaan' => 'Bahan penelitian skripsi.',
        'cara_mendapatkan' => array_key_first(PpidRequest::CARA_MENDAPATKAN),
        'cara_memperoleh' => 'Email',
    ], $ubah);
}

it('menyimpan permohonan PPID dengan status diajukan dan mengirim email', function () {
    $this->post('/ppid/permohonan', permohonanSah())->assertRedirect()->assertSessionHas('terkirim');

    $mohon = PpidRequest::latest('id')->first();
    expect($mohon->status)->toBe('diajukan')
        ->and($mohon->kode_permohonan)->toMatch('/^PPID-\d{4}-\d{5}$/')
        ->and(session('terkirim'))->toBe($mohon->kode_permohonan);
    expect(suratTerkirim())->toHaveCount(1);

    // Badge menu admin menghitung status "diajukan".
    expect(\App\Filament\Resources\PpidRequestResource::getNavigationBadge())->toBe('1');
});

it('menolak permohonan PPID yang tidak sah', function () {
    $this->post('/ppid/permohonan', permohonanSah(['nik' => '123', 'email' => 'bukan-email', 'cara_memperoleh' => 'Teleportasi', 'rincian_informasi' => 'pendek']))
        ->assertSessionHasErrors(['nik', 'email', 'cara_memperoleh', 'rincian_informasi']);
    expect(PpidRequest::count())->toBe(0);
});

it('membersihkan tag HTML dari isian permohonan', function () {
    $this->post('/ppid/permohonan', permohonanSah(['nama_lengkap' => '<b>Pemohon</b><script>alert(1)</script>']));
    expect(PpidRequest::first()->nama_lengkap)->toBe('Pemohonalert(1)');
});

it('mengabaikan permohonan dari bot', function () {
    $this->post('/ppid/permohonan', permohonanSah(['situs_web' => 'spam']))->assertRedirect();
    expect(PpidRequest::count())->toBe(0);
});

it('menampilkan status dan tanggapan PPID bila kode dan email cocok', function () {
    $this->post('/ppid/permohonan', permohonanSah());
    $mohon = PpidRequest::first();
    $mohon->update(['status' => 'disetujui', 'respon_admin' => 'Dokumen dikirim lewat email.', 'catatan_admin' => 'CATATAN RAHASIA PPID', 'handled_at' => now()]);

    $this->post('/ppid/status', ['kode' => strtolower($mohon->kode_permohonan), 'email' => 'pemohon@contoh.TEST'])
        ->assertOk()->assertSee($mohon->kode_permohonan)->assertSee('Disetujui')->assertSee('Dokumen dikirim lewat email.')
        ->assertDontSee('CATATAN RAHASIA PPID')->assertDontSee('6411010101010001');

    $this->post('/ppid/status', ['kode' => $mohon->kode_permohonan, 'email' => 'orang.lain@contoh.test'])
        ->assertSee('Permohonan tidak ditemukan')->assertDontSee('Dokumen dikirim lewat email.');
});

it('menampilkan label untuk status lama "menunggu"', function () {
    expect((new PpidRequest(['status' => 'menunggu']))->status_label)->toBe('Diajukan, menunggu diperiksa');
});

it('menautkan permohonan dari halaman PPID', function () {
    $this->get('/ppid')->assertSee('/ppid/permohonan', false)->assertSee('/ppid/status', false);
});
