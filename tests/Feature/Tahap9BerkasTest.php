<?php

/*
 * Tahap 9: berkas unggahan.
 * File Sharing: tautan unduh/lihat bekerja dan menghormati tingkat akses.
 * media:pindah-ke-public: menyalin unggahan lama dari disk local ke public.
 */

use App\Enums\UserRole;
use App\Filament\Resources\FileSharings\Pages\CreateFileSharing;
use App\Filament\Resources\FileSharings\Pages\EditFileSharing;
use App\Models\FileSharing;
use App\Models\Gallery;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
    Storage::fake('local');
    $this->admin = User::where('email', 'admin@gmail.com')->first();
    $this->admin->update(['role' => UserRole::SuperAdmin]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function berkasBerbagi(bool $publik, int $status = 1): FileSharing
{
    Storage::disk('local')->put('shared-files/laporan.pdf', '%PDF-1.4 isi laporan');

    return FileSharing::create(['title' => 'Laporan Kinerja', 'is_folder' => false, 'file_path' => 'shared-files/laporan.pdf', 'is_public' => $publik, 'status' => $status, 'user_id' => User::first()->id]);
}

it('membuka berkas publik lewat tautan tanpa login', function () {
    $f = berkasBerbagi(true);

    $this->get(route('file-sharing.view', $f->share_code))->assertOk();
    $this->get(route('file-sharing.download', $f->share_code))->assertOk()->assertDownload('laporan-kinerja.pdf');
    expect($f->fresh()->download_count)->toBe(1);
});

it('menyembunyikan berkas dibatasi atau nonaktif dari pengunjung', function () {
    $dibatasi = berkasBerbagi(false);
    $this->get(route('file-sharing.download', $dibatasi->share_code))->assertNotFound();

    $nonaktif = FileSharing::create(['title' => 'Nonaktif', 'is_folder' => false, 'file_path' => 'shared-files/laporan.pdf', 'is_public' => true, 'status' => 0, 'user_id' => User::first()->id]);
    $this->get(route('file-sharing.view', $nonaktif->share_code))->assertNotFound();
    $this->get('/file-sharing/view/kode-tidak-ada')->assertNotFound();
});

it('mengizinkan admin membuka berkas yang dibatasi, tetapi tidak kontributor', function () {
    $f = berkasBerbagi(false);

    $this->actingAs($this->admin)->get(route('file-sharing.download', $f->share_code))->assertOk();
    $this->actingAs(User::factory()->create(['role' => UserRole::Contributor]))
        ->get(route('file-sharing.download', $f->share_code))->assertNotFound();
});

it('menampilkan daftar File Sharing dengan tombol unduh', function () {
    $f = berkasBerbagi(true);

    $this->actingAs($this->admin)->get('/site-admin/file-sharings')->assertOk()
        ->assertSee(route('file-sharing.download', $f->share_code), false);
});

it('menyimpan tingkat akses dari formulir File Sharing', function () {
    $this->actingAs($this->admin);
    Livewire::test(CreateFileSharing::class)
        ->fillForm(['is_folder' => 0, 'title' => 'Berkas Baru', 'file_path' => UploadedFile::fake()->create('data.pdf', 20, 'application/pdf'), 'access_level' => 'public', 'status' => 1])
        ->call('create')
        ->assertHasNoFormErrors();

    $baru = FileSharing::where('title', 'Berkas Baru')->first();
    expect($baru->is_public)->toBeTrue()->and($baru->is_folder)->toBeFalse();
    Storage::disk('local')->assertExists($baru->file_path);

    Livewire::test(EditFileSharing::class, ['record' => $baru->getKey()])
        ->assertSchemaStateSet(['access_level' => 'public'])
        ->fillForm(['access_level' => 'restricted'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($baru->fresh()->is_public)->toBeFalse();
});

it('menyalin unggahan lama dari disk local ke public', function () {
    Storage::disk('local')->put('galleries/lama.jpg', 'foto lama');
    Gallery::create(['title' => 'Foto lama', 'image' => 'galleries/lama.jpg', 'is_active' => true, 'order' => 1]);

    $this->artisan('media:pindah-ke-public --dry-run')->expectsOutputToContain('Akan disalin: 1')->assertSuccessful();
    Storage::disk('public')->assertMissing('galleries/lama.jpg');

    $this->artisan('media:pindah-ke-public')->expectsOutputToContain('Disalin: 1')->assertSuccessful();
    Storage::disk('public')->assertExists('galleries/lama.jpg');
    Storage::disk('local')->assertExists('galleries/lama.jpg');
    $this->get('/galeri')->assertSee('galleries/lama.jpg', false);
});
