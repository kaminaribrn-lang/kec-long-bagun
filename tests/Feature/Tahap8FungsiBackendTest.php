<?php

/*
 * Tahap 8: semua fungsi backend di setiap modul admin berjalan.
 * Untuk SETIAP resource Filament (modul baru otomatis ikut):
 *   daftar  → tabel memuat data dan pencarian tidak error
 *   ubah    → formulir data yang ada bisa dibuka dan disimpan (halaman Edit atau modal Ubah)
 *   tambah  → salinan data yang valid bisa disimpan sebagai data baru (halaman Create atau modal Tambah)
 *   hapus   → aksi Hapus di tabel benar-benar menghapus data
 * Hasilnya dicetak sebagai matriks; semua kegagalan dilaporkan sekaligus.
 */

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    Storage::fake('local');
    $admin = User::where('email', 'admin@gmail.com')->first();
    $admin->update(['role' => UserRole::SuperAdmin]);
    $this->actingAs($admin);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/**
 * Data contoh seperti hasil isian admin untuk modul yang tidak diisi seeder:
 * kolom wajib di formulir terisi dan berkasnya benar-benar ada di penyimpanan.
 */
function contohRealistis(string $model): ?\Illuminate\Database\Eloquent\Model
{
    $disk = Storage::disk('public');
    $berkas = function (string $path) use ($disk) {
        $disk->put($path, str_ends_with($path, '.pdf') ? '%PDF-1.4 contoh' : base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='));

        return $path;
    };
    $userId = User::first()->id;
    $ppid = fn () => \App\Models\Ppid::query()->first() ?? \App\Models\Ppid::create(['name' => 'Informasi Berkala']);

    return match ($model) {
        \App\Models\Slider::class => tap(\App\Models\Slider::create(['caption' => 'Slider contoh', 'status' => 1]), fn ($m) => $m->file()->create(['name' => 'slider.jpg', 'path' => $berkas('sliders/contoh.jpg'), 'disk' => 'public', 'type' => 'image/jpeg', 'user_id' => $userId])),
        \App\Models\Service::class => tap(\App\Models\Service::create(['name' => 'Layanan E-Gov contoh', 'link' => 'https://contoh.test', 'status' => 1, 'user_id' => $userId]), fn ($m) => $m->file()->create(['name' => 'ikon.jpg', 'path' => $berkas('services/contoh.jpg'), 'disk' => 'public', 'type' => 'image/jpeg', 'user_id' => $userId])),
        \App\Models\Gallery::class => \App\Models\Gallery::create(['title' => 'Foto contoh', 'image' => $berkas('galeri/contoh.jpg'), 'is_active' => true, 'order' => 1]),
        \App\Models\HomeAnnouncement::class => \App\Models\HomeAnnouncement::create(['title' => 'Poster contoh', 'image' => $berkas('home-announcements/contoh.jpg'), 'status' => true, 'order' => 1]),
        \App\Models\BeritaVisualIg::class => \App\Models\BeritaVisualIg::create(['title' => 'Visual contoh', 'image' => $berkas('berita-visual-ig/contoh.jpg'), 'is_active' => true, 'order' => 1]),
        \App\Models\FileSharing::class => \App\Models\FileSharing::create(['title' => 'Berkas contoh', 'is_folder' => false, 'file_path' => tap('shared-files/contoh.pdf', fn ($p) => Storage::disk('local')->put($p, '%PDF-1.4 contoh')), 'is_public' => true, 'status' => 1, 'user_id' => $userId, 'type' => 'application/pdf', 'size' => 15]),
        \App\Models\PpidItem::class => \App\Models\PpidItem::create(['ppid_id' => $ppid()->id, 'name' => 'Item PPID contoh', 'file' => $berkas('ppid/contoh.pdf')]),
        \App\Models\PpidAbout::class => \App\Models\PpidAbout::create(['profil' => '<p>Profil</p>', 'visi' => '<p>Visi</p>', 'misi' => '<p>Misi</p>', 'maklumat' => '<p>Maklumat</p>']),
        \App\Models\WbsAbout::class => \App\Models\WbsAbout::create(['title' => 'Tentang WBS', 'description' => '<p>Deskripsi WBS</p>', 'is_active' => true]),
        default => null,
    };
}

/** Ubah nilai yang biasanya unik (slug, email, kode, nama) supaya salinan bisa disimpan sebagai data baru. */
function jadikanSalinan(array $data): array
{
    // Halaman Dinamis: satu menu hanya punya satu halaman, jadi salinan tidak ditautkan ke menu.
    if (array_key_exists('menu_id', $data)) {
        $data['menu_id'] = null;
    }
    foreach ($data as $kunci => $nilai) {
        if (! is_string($nilai) || $nilai === '') {
            continue;
        }
        $data[$kunci] = match (true) {
            $kunci === 'email' => 'salinan.' . Str::random(4) . '.' . $nilai,
            in_array($kunci, ['slug', 'username', 'share_token']) || Str::startsWith($kunci, 'kode') => $nilai . '-salinan' . Str::lower(Str::random(3)),
            in_array($kunci, ['name', 'nama', 'title', 'judul', 'caption', 'label']) => $nilai . ' (salinan)',
            default => $nilai,
        };
    }

    return $data;
}

/** Halaman dan aksi yang tersedia untuk satu resource. */
function halamanResource(string $resource): array
{
    $pages = collect($resource::getPages())->map(fn ($reg) => $reg->getPage());

    return [
        // Halaman Dinamis: indeksnya pemilih menu, tabelnya di halaman "list".
        'list' => $pages->get('list') ?? $pages->get('index'),
        'create' => $pages->get('create'),
        'edit' => $pages->get('edit'),
    ];
}

function adaAksiTabel($lw, string $nama, $record): bool
{
    try {
        $lw->assertTableActionExists($nama, record: $record);

        return true;
    } catch (\Throwable) {
        return false;
    }
}

function adaAksiHeader($lw, string $nama): bool
{
    try {
        $lw->assertActionExists($nama);

        return true;
    } catch (\Throwable) {
        return false;
    }
}

function galatSingkat(\Throwable $e): string
{
    return Str::limit(trim(preg_replace('/\s+/', ' ', $e->getMessage())), 220);
}

it('menjalankan daftar, ubah, tambah, dan hapus di setiap modul admin', function () {
    $panel = Filament::getPanel('admin');
    $matriks = [];
    $gagal = [];

    foreach ($panel->getResources() as $resource) {
        $nama = class_basename($resource);
        $model = $resource::getModel();
        $hal = halamanResource($resource);
        $baris = ['daftar' => '–', 'ubah' => '–', 'tambah' => '–', 'hapus' => '–'];
        $record = $model::query()->first() ?? contohRealistis($model) ?? isiContoh($model);

        if (! $record) {
            $matriks[$nama] = ['daftar' => 'tanpa data'] + $baris;
            continue;
        }

        // ---------- daftar ----------
        $list = null;
        if ($hal['list']) {
            try {
                $list = Livewire::test($hal['list'])->assertSuccessful();
                if ($list->instance() instanceof \Filament\Tables\Contracts\HasTable) {
                    $list->searchTable('kata-yang-tidak-ada-xyz')->assertSuccessful()->searchTable(null);
                    $baris['daftar'] = 'ok';
                } else {
                    // Halaman indeks khusus tanpa tabel (mis. pemilih menu Halaman Dinamis).
                    $list = null;
                    $baris['daftar'] = 'ok (khusus)';
                }
            } catch (\Throwable $e) {
                $baris['daftar'] = 'GAGAL';
                $gagal[] = "{$nama} daftar: " . galatSingkat($e);
            }
        }

        // ---------- ubah ----------
        $state = null;
        try {
            if ($hal['edit']) {
                $lw = Livewire::test($hal['edit'], ['record' => $record->getRouteKey()]);
                $state = $lw->get('data');
                $lw->call('save')->assertHasNoFormErrors();
                $baris['ubah'] = 'ok';
            } elseif ($list && adaAksiTabel($list, 'edit', $record)) {
                $list->mountTableAction('edit', $record);
                $state = $list->get('mountedActions.0.data') ?? $list->get('mountedTableActionsData.0');
                $list->callMountedTableAction()->assertHasNoTableActionErrors();
                $baris['ubah'] = 'ok (modal)';
            }
        } catch (\Throwable $e) {
            $baris['ubah'] = 'GAGAL';
            $gagal[] = "{$nama} ubah: " . galatSingkat($e);
        }

        // ---------- tambah ----------
        if (is_array($state) && $resource::canCreate()) {
            $data = jadikanSalinan($state);
            if ($model === User::class) {
                $data = array_merge($data, ['password' => 'RahasiaUji#2026', 'passwordConfirmation' => 'RahasiaUji#2026', 'password_confirmation' => 'RahasiaUji#2026']);
            }
            $jumlah = $model::query()->count();
            try {
                if ($hal['create']) {
                    Livewire::test($hal['create'])->fillForm($data)->call('create')->assertHasNoFormErrors();
                    $baris['tambah'] = 'ok';
                } elseif ($list && adaAksiHeader($list, 'create')) {
                    Livewire::test($hal['list'])->callAction('create', $data)->assertHasNoActionErrors();
                    $baris['tambah'] = 'ok (modal)';
                }
                if (Str::startsWith($baris['tambah'], 'ok') && $model::query()->count() !== $jumlah + 1) {
                    throw new RuntimeException('data baru tidak tersimpan (jumlah ' . $jumlah . ' → ' . $model::query()->count() . ')');
                }
            } catch (\Throwable $e) {
                $baris['tambah'] = 'GAGAL';
                $gagal[] = "{$nama} tambah: " . galatSingkat($e);
            }
        }

        // ---------- hapus ----------
        if ($list) {
            try {
                $target = $model::query()->latest($record->getKeyName())->first();
                $lw = Livewire::test($hal['list']);
                if (adaAksiTabel($lw, 'delete', $target)) {
                    $lw->callTableAction('delete', $target);
                    $masih = $model::query()->whereKey($target->getKey())->exists();
                    if ($masih) {
                        throw new RuntimeException('data masih ada setelah dihapus');
                    }
                    $baris['hapus'] = 'ok';
                }
            } catch (\Throwable $e) {
                $baris['hapus'] = 'GAGAL';
                $gagal[] = "{$nama} hapus: " . galatSingkat($e);
            }
        }

        $matriks[$nama] = $baris;
    }

    // Cetak matriks hasil ("–" = fungsi itu memang tidak disediakan modulnya).
    $out = "\n  " . str_pad('Modul', 28) . str_pad('daftar', 12) . str_pad('ubah', 14) . str_pad('tambah', 14) . "hapus\n";
    foreach ($matriks as $nama => $b) {
        $out .= '  ' . str_pad($nama, 28) . str_pad($b['daftar'], 12) . str_pad($b['ubah'], 14) . str_pad($b['tambah'], 14) . $b['hapus'] . "\n";
    }
    fwrite(STDERR, $out);

    expect($gagal)->toBe([]);
});
