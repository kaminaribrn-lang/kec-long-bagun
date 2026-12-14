<?php

namespace App\Filament\Resources\WebsiteIdentities\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Schema;

class WebsiteIdentityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                \Filament\Schemas\Components\Tabs::make('WebsiteIdentityTabs')
                    ->tabs([
                        \Filament\Schemas\Components\Tabs\Tab::make('Identitas & Kontak')
                            ->icon('heroicon-m-identification')
                            ->schema([
                                // ── Informasi Dasar ──────────────────────────────────────────
                Section::make(__('Informasi Dasar'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Nama Website'))
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('description')
                            ->label(__('Deskripsi Website'))
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('welcome_title')
                            ->label(__('Judul besar beranda'))
                            ->placeholder('Kecamatan Long Bagun')
                            ->helperText(__('Kata pertama tampil di baris pertama, sisanya di baris kedua dengan warna aksen. Pakai tanda | untuk menentukan sendiri titik pisahnya. Bila kosong: "Kecamatan Long Bagun".'))
                            ->columnSpanFull(),

                        Textarea::make('welcome_subtitle')
                            ->label(__('Kalimat pengantar beranda'))
                            ->placeholder(__('Syarat layanan, data sebelas kampung, berita, dan dokumen publik Kantor Camat Long Bagun dalam satu tempat.'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // ── Logo & Ikon ───────────────────────────────────────────────
                Section::make(__('Logo & Ikon'))
                    ->schema([
                        FileUpload::make('logo')
                            ->label(__('Logo Utama (Kabupaten)'))
                            ->image()
                            ->disk('public')
                            ->directory('identity')
                            ->visibility('public')
                            ->preserveFilenames()
                            ->helperText(__('Lambang yang tampil di header dan footer.')),

                        FileUpload::make('favicon')
                            ->label(__('Favicon'))
                            ->image()
                            ->disk('public')
                            ->directory('identity')
                            ->visibility('public')
                            ->preserveFilenames(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // ── Kontak ────────────────────────────────────────────────────
                Section::make(__('Kontak'))
                    ->schema([
                        TextInput::make('email')
                            ->email(),

                        TextInput::make('phone')
                            ->tel(),

                        TextInput::make('whatsapp')
                            ->label(__('Nomor WhatsApp'))
                            ->tel()
                            ->placeholder(__('Contoh: 081138133333')),

                        Textarea::make('address')
                            ->label(__('Alamat Kantor'))
                            ->rows(3)
                            ->columnSpanFull(),
                            
                        Textarea::make('google_maps_embed')
                            ->label(__('Google Maps Embed (Iframe)'))
                            ->placeholder(__('Tempel kode <iframe src="..."> dari Google Maps di sini'))
                            ->rows(4)
                            ->columnSpanFull()
                            ->helperText(__('Gunakan fitur "Share > Embed a map" di Google Maps untuk mendapatkan kodenya.')),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // ── Media Sosial ──────────────────────────────────────────────
                Section::make(__('Media Sosial (Dinamis)'))
                    ->description(__('Tambahkan link media sosial sebanyak yang Anda butuhkan.'))
                    ->schema([
                        Repeater::make('social_links')
                            ->label('')
                            ->schema([
                                \Filament\Forms\Components\TextInput::make('platform')
                                    ->label(__('Platform'))
                                    ->placeholder(__('Ketik nama platform (contoh: Threads)'))
                                    ->datalist([
                                        'Facebook',
                                        'Instagram',
                                        'Twitter / X',
                                        'YouTube',
                                        'TikTok',
                                        'LinkedIn',
                                        'WhatsApp',
                                        'Telegram',
                                    ])
                                    ->required(),
                                TextInput::make('url')
                                    ->label(__('URL / Link Profil'))
                                    ->url()
                                    ->required(),
                                TextInput::make('nama')
                                    ->label(__('Nama akun (opsional)'))
                                    ->placeholder(__('Bila kosong: nama akun di tab Teks Halaman')),
                                TextInput::make('keterangan')
                                    ->label(__('Keterangan singkat (opsional)'))
                                    ->placeholder(__('Contoh: Foto dan info kegiatan')),
                            ])
                            ->columns(2)
                            ->reorderable()
                            ->collapsible()
                            ->addActionLabel(__('+ Tambah Media Sosial'))
                            ->itemLabel(fn (array $state): ?string => $state['platform'] ? ucfirst($state['platform']) : null),
                    ])
                    ->columnSpanFull(),

                            ]),
                        \Filament\Schemas\Components\Tabs\Tab::make('Footer')
                            ->icon('heroicon-m-bars-3-bottom-left')
                            ->schema([
                // ── Link-Link Footer ──────────────────────────────────────────
                Section::make(__('Link-Link Footer'))
                    ->description(__('Kelola link yang ditampilkan di bagian footer website'))
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                // Kolom 1: Link Terkait
                                Repeater::make('footer_links_related')
                                    ->label(__('Kolom "Tautan instansi"'))
                                    ->schema([
                                        TextInput::make('label')
                                            ->label(__('Nama Link'))
                                            ->placeholder(__('Contoh: KEMENDAGRI'))
                                            ->required(),
                                        TextInput::make('url')
                                            ->label(__('URL'))
                                            ->url()
                                            ->placeholder('https://')
                                            ->required(),
                                    ])
                                    ->columns(1)
                                    ->reorderable()
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                                    ->addActionLabel(__('+ Tambah Link Terkait')),

                                // Kolom 2: Jelajahi
                                Repeater::make('teks.footer_jelajahi')
                                    ->label(__('Kolom "Jelajahi"'))
                                    ->helperText(__('Bila kosong, dipakai: Profil kecamatan, Sebelas kampung, Layanan, Data wilayah, Kontak.'))
                                    ->schema([
                                        TextInput::make('label')
                                            ->label(__('Nama Link'))
                                            ->required(),
                                        TextInput::make('url')
                                            ->label(__('Alamat'))
                                            ->placeholder('/kampung atau https://...')
                                            ->required(),
                                    ])
                                    ->columns(1)
                                    ->defaultItems(0)
                                    ->reorderable()
                                    ->collapsible()
                                    ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                                    ->addActionLabel(__('+ Tambah Link')),
                            ]),
                    ])
                    ->columnSpanFull(),

                            ]),
                        \Filament\Schemas\Components\Tabs\Tab::make('Kecamatan')
                            ->icon('heroicon-m-map')
                            ->schema([
                                Section::make(__('Peringatan darurat'))
                                    ->description(__('Pita di paling atas semua halaman. Tampil hanya saat dinyalakan.'))
                                    ->schema([
                                        Toggle::make('alert_active')->label(__('Nyalakan pita peringatan')),
                                        \Filament\Forms\Components\Select::make('alert_level')->label(__('Tingkat'))
                                            ->options(['info' => 'Info', 'waspada' => 'Waspada', 'bahaya' => 'Bahaya'])->default('info'),
                                        TextInput::make('alert_text')->label(__('Teks peringatan'))->maxLength(500)->columnSpanFull(),
                                    ])->columns(2),

                                Section::make(__('Pelayanan dan lokasi'))
                                    ->schema([
                                        TextInput::make('jam_pelayanan')->label(__('Jam pelayanan'))->placeholder('Senin–Jumat, 08.00–16.00 WITA')
                                            ->helperText(__('Bila kosong, halaman depan menampilkan [JAM PELAYANAN].'))->columnSpanFull(),
                                        TextInput::make('latitude')->label(__('Lintang kantor (desimal)'))->numeric()->step(0.000001),
                                        TextInput::make('longitude')->label(__('Bujur kantor (desimal)'))->numeric()->step(0.000001),
                                    ])->columns(2),

                                Section::make(__('Gambar utama beranda'))
                                    ->schema([
                                        FileUpload::make('hero_image')->label(__('Foto latar beranda'))
                                            ->image()->disk('public')->visibility('public')->directory('beranda')
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                            ->imageResizeMode('contain')->imageResizeTargetWidth('1600')->imageResizeTargetHeight('1100')->imageResizeUpscale(false)
                                            ->maxSize(4096)
                                            ->helperText(__('Foto lebar Sungai Mahakam atau Batu Dinding. Bila kosong, dipakai foto bawaan.')),
                                        TextInput::make('hero_image_kredit')->label(__('Kredit foto latar'))
                                            ->helperText(__('Nama pemotret atau pemilik foto. Tampil di pojok bawah gambar utama; kosongkan untuk menyembunyikan.')),
                                    ]),

                                Section::make(__('Geografi dan batas wilayah'))
                                    ->description(__('Tampil di halaman modul "Geografi & Peta". Sejarah serta visi dan misi diatur lewat menu Halaman Dinamis.'))
                                    ->schema([
                                        \Filament\Forms\Components\RichEditor::make('geografi')->label(__('Uraian geografi'))->columnSpanFull(),
                                        TextInput::make('batas_utara')->label(__('Batas utara')),
                                        TextInput::make('batas_timur')->label(__('Batas timur')),
                                        TextInput::make('batas_selatan')->label(__('Batas selatan')),
                                        TextInput::make('batas_barat')->label(__('Batas barat')),
                                    ])->columns(2)->collapsible(),

                                Section::make(__('Cara menuju Long Bagun'))
                                    ->schema([
                                        Repeater::make('akses')->label(__('Jalur'))
                                            ->schema([
                                                TextInput::make('jalur')->label(__('Nama jalur'))->required()->placeholder('Sungai'),
                                                Textarea::make('isi')->label(__('Penjelasan'))->rows(3)->required(),
                                            ])
                                            ->itemLabel(fn (array $state): ?string => $state['jalur'] ?? null)
                                            ->defaultItems(0)->collapsible()->addActionLabel(__('Tambah jalur')),
                                        Textarea::make('akses_catatan')->label(__('Catatan (misalnya rawan banjir)'))->rows(2),
                                        \Filament\Forms\Components\DatePicker::make('akses_diperbarui')->label(__('Tanggal pembaruan terakhir'))->native(false)->displayFormat('d/m/Y'),
                                    ])->collapsible(),
                            ]),
                        \Filament\Schemas\Components\Tabs\Tab::make('Teks Halaman')
                            ->icon('heroicon-m-pencil-square')
                            ->schema([
                                Section::make(__('Nama dan kode wilayah'))
                                    ->description(__('Dipakai di header, footer, halaman Kontak, Geografi, popup WhatsApp, dan data untuk mesin pencari. Kosongkan untuk memakai teks bawaan (yang tampil abu-abu).'))
                                    ->schema([
                                        TextInput::make('teks.nama_kantor')->label(__('Nama kantor'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['nama_kantor']),
                                        TextInput::make('teks.nama_kabupaten')->label(__('Nama kabupaten (di bawah nama situs)'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['nama_kabupaten']),
                                        TextInput::make('teks.kota')->label(__('Kota / ibu kota kecamatan'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['kota']),
                                        TextInput::make('teks.provinsi')->label(__('Provinsi'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['provinsi']),
                                        TextInput::make('teks.kode_pos')->label(__('Kode pos'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['kode_pos']),
                                        TextInput::make('teks.kode_wilayah')->label(__('Kode wilayah kecamatan'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['kode_wilayah']),
                                        TextInput::make('teks.zona_waktu')->label(__('Zona waktu'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['zona_waktu']),
                                        TextInput::make('teks.alamat_singkat')->label(__('Alamat singkat di footer'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['alamat_singkat'])->columnSpanFull(),
                                    ])->columns(2),

                                Section::make(__('Beranda'))
                                    ->schema([
                                        TextInput::make('teks.hero_label')->label(__('Label kecil di atas judul'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['hero_label']),
                                        TextInput::make('teks.hero_sumber_data')->label(__('Keterangan sumber angka kunci'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['hero_sumber_data']),
                                        TextInput::make('teks.sosmed_nama')->label(__('Nama akun media sosial'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['sosmed_nama'])->helperText(__('Dipakai di daftar akun media sosial bila nama per akun tidak diisi.')),
                                    ])->columns(2),

                                Section::make(__('Judul bagian beranda'))
                                    ->description(__('Kosongkan untuk memakai teks bawaan (tampil samar di kolom). Pada judul, tanda | memisahkan bagian yang diberi warna aksen, mis. "Berita dan|pengumuman". Pada judul Kampung, {jumlah} diganti jumlah kampung.'))
                                    ->schema(collect(\App\Support\Situs::TEKS_BERANDA_LABEL)->map(
                                        fn (string $label, string $kunci) => (str_ends_with($kunci, '_lead') || str_ends_with($kunci, '_teks') || str_ends_with($kunci, '_sumber')
                                            ? TextInput::make("teks.{$kunci}")->columnSpanFull()
                                            : TextInput::make("teks.{$kunci}"))
                                            ->label($label)
                                            ->placeholder(\App\Support\Situs::TEKS_BAWAAN[$kunci])
                                            ->maxLength(255)
                                    )->values()->all())
                                    ->columns(2)
                                    ->collapsible(),

                                Section::make(__('Popup WhatsApp'))
                                    ->description(__('Tombol WhatsApp di pojok kanan bawah semua halaman. Nomornya diatur di tab Identitas & Kontak.'))
                                    ->schema([
                                        TextInput::make('teks.wa_label')->label(__('Keterangan di bawah nama kantor'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['wa_label']),
                                        Textarea::make('teks.wa_sapaan')->label(__('Kalimat sapaan'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['wa_sapaan'])->rows(2)->columnSpanFull(),
                                        TextInput::make('teks.wa_pesan_awal')->label(__('Pesan awal yang terisi di WhatsApp'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['wa_pesan_awal'])->columnSpanFull(),
                                    ])->columns(2),

                                Section::make(__('Tautan luar'))
                                    ->schema([
                                        TextInput::make('teks.lapor_label')->label(__('Teks tautan pengaduan nasional'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['lapor_label']),
                                        TextInput::make('teks.lapor_url')->label(__('Alamat pengaduan nasional'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['lapor_url'])->url()->helperText(__('Tampil di halaman Pengaduan warga.')),
                                        TextInput::make('teks.data_rujukan_label')->label(__('Nama publikasi rujukan data'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['data_rujukan_label']),
                                        TextInput::make('teks.data_rujukan_url')->label(__('Alamat publikasi rujukan data'))->placeholder(\App\Support\Situs::TEKS_BAWAAN['data_rujukan_url'])->url()->helperText(__('Tampil di bawah halaman Data.')),
                                    ])->columns(2),

                                Section::make(__('Judul dan pengantar halaman'))
                                    ->description(__('Judul, pengantar, dan deskripsi SEO halaman Kampung, Layanan, Berita, Pengumuman, Agenda, Galeri, Data, Wisata, PPID, dan Kontak diatur lewat Website → Halaman: buat halaman dengan templat modulnya, lalu hubungkan ke menu yang alamatnya sama (mis. /kampung).'))
                                    ->schema([]),
                            ]),
                        \Filament\Schemas\Components\Tabs\Tab::make('Integrasi & SEO')
                            ->icon('heroicon-m-globe-alt')
                            ->schema([
                                // ── GPR Kominfo Widget ────────────────────────────────────────
                Section::make(__('GPR Kominfo Widget'))
                    ->description(__('Konfigurasi widget berita GPR Kominfo yang tampil di halaman utama website.'))
                    ->schema([
                        Toggle::make('gpr_widget_status')
                            ->label(__('Aktifkan Widget GPR Kominfo'))
                            ->helperText(__('Menampilkan widget berita GPR Komdigi di bawah daftar pengumuman beranda.'))
                            ->default(false),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // ── Survey Kepuasan Masyarakat ────────────────────────────────
                Section::make(__('Survey Kepuasan Masyarakat'))
                    ->description(__('Konfigurasi koneksi Survey Kepuasan Masyarakat.'))
                    ->schema([
                        TextInput::make('survey_link_url')
                            ->label(__('URL Survey Kepuasan Masyarakat'))
                            ->url()
                            ->placeholder('https://eskm-inspektorat.akkreatif.my.id/')
                            ->default('https://eskm-inspektorat.akkreatif.my.id/')
                            ->helperText(__('URL alamat website e-SKM (Survey Kepuasan Masyarakat). Tombol "Isi E-SKM" di beranda (sebelah Pengaduan warga) mengarah ke link ini; kosongkan untuk menyembunyikan tombol.'))
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),

                // ── SEO & Analytics ───────────────────────────────────────────
                Section::make(__('SEO & Analytics'))
                    ->description(__('Pengaturan global untuk optimasi mesin pencari dan analitik.'))
                    ->schema([
                        TextInput::make('seo.default_meta_title')
                            ->label(__('Default Meta Title'))
                            ->placeholder(__('Biarkan kosong untuk menggunakan Nama Website'))
                            ->columnSpanFull(),
                        
                        Textarea::make('seo.default_meta_description')
                            ->label(__('Default Meta Description'))
                            ->placeholder(__('Biarkan kosong untuk menggunakan Deskripsi Website'))
                            ->rows(3)
                            ->columnSpanFull(),
                            
                        FileUpload::make('seo.default_meta_image')
                            ->label(__('Default Share Image (Open Graph)'))
                            ->image()
                            ->disk('public')
                            ->directory('seo')
                            ->visibility('public')
                            ->preserveFilenames()
                            ->helperText(__('Gambar yang muncul saat link website dibagikan ke media sosial. Biarkan kosong untuk menggunakan Logo Utama.'))
                            ->columnSpanFull(),
                            
                        TextInput::make('seo.google_analytics_id')
                            ->label(__('Google Analytics ID'))
                            ->placeholder(__('Contoh: G-XXXXXXXXXX'))
                            ->helperText(__('Bila kosong, dipakai GOOGLE_ANALYTICS_ID dari berkas .env server.'))
                            ->columnSpanFull(),
                    ])
                    ->columns(1)
                    ->columnSpanFull(),
                            ]),
                    ])
                    ->columnSpanFull(),
            ])
            ->columns(1);
    }
}
