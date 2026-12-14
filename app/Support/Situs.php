<?php

namespace App\Support;

use App\Models\WebsiteIdentity;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Pembantu tampilan halaman depan: pengaturan situs, format angka Indonesia,
 * tautan berkas unggahan, dan teks pengganti untuk data yang belum diisi.
 */
class Situs
{
    /** Pengaturan situs; dibaca sekali per permintaan. */
    public static function pengaturan(): WebsiteIdentity
    {
        if (! app()->bound('situs.pengaturan')) {
            app()->scoped('situs.pengaturan', fn () => WebsiteIdentity::query()->latest('id')->first() ?? new WebsiteIdentity());
        }

        return app('situs.pengaturan');
    }

    /**
     * Teks dan tautan halaman depan yang diatur di Identitas Website → tab "Teks Halaman".
     * Nilai bawaan dipakai selama admin belum mengisinya.
     */
    public const TEKS_BAWAAN = [
        'nama_kantor' => 'Kantor Camat Long Bagun',
        'nama_kabupaten' => 'Kabupaten Mahakam Ulu',
        'kota' => 'Ujoh Bilang',
        'provinsi' => 'Kalimantan Timur',
        'kode_pos' => '75767',
        'kode_wilayah' => '64.11.01',
        'zona_waktu' => 'WITA (UTC+8)',
        'alamat_singkat' => 'Ujoh Bilang, Kabupaten Mahakam Ulu, Kalimantan Timur 75767',
        'hero_label' => 'Portal resmi · Hulu Sungai Mahakam',
        'hero_sumber_data' => 'data : BPS Mahakam Ulu',
        'wa_label' => 'WhatsApp layanan',
        'wa_sapaan' => 'Ada yang bisa kami bantu? Kirim pertanyaan seputar layanan kantor camat lewat WhatsApp.',
        'wa_pesan_awal' => 'Halo Kantor Camat Long Bagun, saya ingin bertanya.',
        'lapor_label' => 'Lapor lewat SP4N-LAPOR',
        'lapor_url' => 'https://www.lapor.go.id/',
        'data_rujukan_label' => 'BPS Kabupaten Mahakam Ulu',
        'data_rujukan_url' => 'https://mahulukab.bps.go.id/',
        'sosmed_nama' => 'Kecamatan Long Bagun',

        // Judul bagian beranda. Tanda | memisahkan bagian yang diberi warna aksen; {jumlah} diganti jumlah kampung.
        'beranda_tombol_hero' => 'Lihat layanan',
        'beranda_layanan_tag' => 'Layanan',
        'beranda_layanan_judul' => 'Urus dokumen|tanpa bolak-balik',
        'beranda_layanan_lead' => 'Cek syarat dan alur sebelum datang ke kantor camat.',
        'beranda_formulir_judul' => 'Unduh formulir',
        'beranda_pengaduan_judul' => 'Pengaduan warga',
        'beranda_pengaduan_teks' => 'Sampaikan keluhan atau masukan. Pesan langsung masuk ke kantor camat.',
        'beranda_skm_judul' => 'Isi E-SKM',
        'beranda_skm_teks' => 'Survei Kepuasan Masyarakat. Bantu kami meningkatkan mutu pelayanan.',
        'beranda_berita_tag' => 'Informasi',
        'beranda_berita_judul' => 'Berita dan|pengumuman',
        'beranda_poster_tag' => 'Pengumuman',
        'beranda_poster_judul' => 'Pengumuman|bergambar',
        'beranda_kampung_tag' => 'Wilayah',
        'beranda_kampung_judul' => '{jumlah} kampung di|hulu Mahakam',
        'beranda_kampung_lead' => 'Pilih kampung untuk melihat petinggi, luas, penduduk, dan potensinya.',
        'beranda_peta_judul' => 'Peta Kecamatan Long Bagun',
        'beranda_peta_sumber' => 'Batas kampung dari BIG (delineasi batas desa 2018, bersifat indikatif).',
        'beranda_wisata_tag' => 'Potensi dan wisata',
        'beranda_wisata_judul' => 'Jelajahi|Long Bagun',
        'beranda_sosmed_tag' => 'Media sosial',
        'beranda_sosmed_judul' => 'Ikuti kami di|media sosial',
        'beranda_sosmed_lead' => 'Kabar kegiatan dan pengumuman terbaru juga kami bagikan lewat akun resmi berikut.',
    ];

    /** Label isian admin untuk judul bagian beranda, sesuai urutan tampil di beranda. */
    public const TEKS_BERANDA_LABEL = [
        'beranda_tombol_hero' => 'Tombol utama di gambar beranda',
        'beranda_layanan_tag' => 'Layanan: label kecil',
        'beranda_layanan_judul' => 'Layanan: judul',
        'beranda_layanan_lead' => 'Layanan: kalimat pengantar',
        'beranda_formulir_judul' => 'Kartu formulir: judul',
        'beranda_pengaduan_judul' => 'Kartu pengaduan: judul',
        'beranda_pengaduan_teks' => 'Kartu pengaduan: keterangan',
        'beranda_skm_judul' => 'Kartu E-SKM: judul',
        'beranda_skm_teks' => 'Kartu E-SKM: keterangan',
        'beranda_berita_tag' => 'Berita: label kecil',
        'beranda_berita_judul' => 'Berita: judul',
        'beranda_poster_tag' => 'Pengumuman bergambar: label kecil',
        'beranda_poster_judul' => 'Pengumuman bergambar: judul',
        'beranda_kampung_tag' => 'Kampung: label kecil',
        'beranda_kampung_judul' => 'Kampung: judul',
        'beranda_kampung_lead' => 'Kampung: kalimat pengantar',
        'beranda_peta_judul' => 'Peta: judul',
        'beranda_peta_sumber' => 'Peta: keterangan sumber',
        'beranda_wisata_tag' => 'Wisata: label kecil',
        'beranda_wisata_judul' => 'Wisata: judul',
        'beranda_sosmed_tag' => 'Media sosial: label kecil',
        'beranda_sosmed_judul' => 'Media sosial: judul',
        'beranda_sosmed_lead' => 'Media sosial: kalimat pengantar',
    ];

    /** Tautan bawaan kolom "Jelajahi" di footer: [label, url]. */
    public const JELAJAHI_BAWAAN = [
        ['label' => 'Profil kecamatan', 'url' => '/profil/sejarah'],
        ['label' => 'Sebelas kampung', 'url' => '/kampung'],
        ['label' => 'Layanan', 'url' => '/layanan'],
        ['label' => 'Data wilayah', 'url' => '/data'],
        ['label' => 'Kontak', 'url' => '/kontak'],
    ];

    /** Satu teks halaman depan dari pengaturan, atau nilai bawaannya. */
    public static function teks(string $kunci): string
    {
        $nilai = data_get(self::pengaturan()->teks, $kunci);

        return filled($nilai) ? (string) $nilai : (self::TEKS_BAWAAN[$kunci] ?? '');
    }

    /**
     * Judul bagian siap tampil: teks sesudah tanda | diberi warna aksen (<span>).
     * Penanda seperti {jumlah} diganti nilai di $ganti. Teks admin selalu di-escape.
     */
    public static function judul(string $kunci, array $ganti = []): \Illuminate\Support\HtmlString
    {
        $teks = strtr(self::teks($kunci), $ganti);
        [$awal, $aksen] = str_contains($teks, '|') ? array_map('trim', explode('|', $teks, 2)) : [$teks, ''];

        return new \Illuminate\Support\HtmlString(e($awal) . ($aksen !== '' ? ' <span>' . e($aksen) . '</span>' : ''));
    }

    /** Tautan kolom "Jelajahi" di footer, siap dipakai: [label, url]. */
    public static function tautanJelajahi(): array
    {
        $isian = collect(data_get(self::pengaturan()->teks, 'footer_jelajahi'))
            ->filter(fn ($t) => is_array($t) && filled($t['label'] ?? null) && filled($t['url'] ?? null))
            ->values()->all();

        return collect($isian ?: self::JELAJAHI_BAWAAN)
            ->map(fn ($t) => ['label' => $t['label'], 'url' => Str::startsWith($t['url'], ['http://', 'https://']) ? $t['url'] : url($t['url'])])
            ->all();
    }

    /** 16744 menjadi "16.744"; 4801.22 menjadi "4.801,22". */
    public static function angka(int|float|string|null $nilai, ?int $desimal = null): string
    {
        if ($nilai === null || $nilai === '') {
            return '';
        }

        $nilai = (float) $nilai;
        $desimal ??= (floor($nilai) == $nilai) ? 0 : 2;

        return number_format($nilai, $desimal, ',', '.');
    }

    /** Nilai yang sudah diisi, atau teks pengganti "[LABEL]" sesuai aturan PRD bagian 10. */
    public static function isi(mixed $nilai, string $label): HtmlString
    {
        if (filled($nilai)) {
            return new HtmlString(e($nilai));
        }

        return new HtmlString('<span class="tbd">[' . e(Str::upper($label)) . ']</span>');
    }

    /**
     * Konten dari editor admin, siap ditampilkan: blok video diubah menjadi pemutar,
     * dan alamat gambar unggahan dibuat relatif agar tidak terikat nama domain.
     */
    public static function konten(?string $html): HtmlString
    {
        $html = preg_replace_callback('#<div\b(?=[^>]*data-type="customBlock")([^>]*)>\s*</div>#i', function (array $m): string {
            preg_match('#data-id="([^"]*)"#', $m[1], $id);
            preg_match('#data-config="([^"]*)"#', $m[1], $config);
            $config = json_decode(html_entity_decode($config[1] ?? '', ENT_QUOTES | ENT_HTML5), true);

            if (($id[1] ?? null) !== \App\Filament\RichEditor\VideoBlock::getId() || ! is_array($config)) {
                return '';
            }

            return (string) \App\Filament\RichEditor\VideoBlock::toHtml($config, []);
        }, (string) $html);

        $html = preg_replace('#(\ssrc=")https?://[^/"]+(/storage/)#i', '$1$2', (string) $html);

        return new HtmlString($html);
    }

    /** Tautan publik untuk berkas unggahan admin (disk public), atau null bila belum ada. */
    public static function berkas(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        $path = preg_replace('#^(?:storage/app/public/|app/public/|public/storage/|public/|storage/)#i', '', ltrim(str_replace('\\', '/', $path), '/'));

        if (Storage::disk('public')->exists($path)) {
            return route('media.public', ['path' => $path]);
        }

        return null;
    }

    /** Nomor WhatsApp dalam format internasional untuk wa.me, atau null bila belum diisi. */
    public static function nomorWa(): ?string
    {
        $nomor = preg_replace('/\D+/', '', (string) self::pengaturan()->whatsapp);

        if ($nomor === '') {
            return null;
        }

        return Str::startsWith($nomor, '0') ? '62' . substr($nomor, 1) : $nomor;
    }

    /**
     * Menu utama situs: [teks, url, aktif, anak[]].
     * Dibaca dari Menu Website di panel admin; susunan bawaan PRD hanya dipakai bila menu masih kosong.
     */
    public static function menu(): array
    {
        $menu = Halaman::navigasi();

        if ($menu !== []) {
            return $menu;
        }

        return [
            ['Beranda', url('/'), request()->is('/'), []],
            ['Kampung', url('/kampung'), request()->is('kampung*'), []],
            ['Layanan', url('/layanan'), request()->is('layanan*'), []],
            ['Berita', url('/berita'), request()->is('berita*'), []],
            ['Kontak', url('/kontak'), request()->is('kontak'), []],
        ];
    }
}
