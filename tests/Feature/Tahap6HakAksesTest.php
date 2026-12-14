<?php

/*
 * Tahap 6: hak akses panel admin per peran.
 * Data pribadi warga (pengaduan, permohonan PPID berisi NIK), pengguna, dan identitas website
 * hanya untuk super admin; editor dan kontributor tetap bisa mengelola berita.
 */

use App\Enums\UserRole;
use App\Models\User;

beforeEach(fn () => $this->seed());

function penggunaPeran(UserRole $peran): User
{
    return User::factory()->create(['role' => $peran]);
}

$khususSuperAdmin = ['/site-admin/pengaduans', '/site-admin/ppid-requests', '/site-admin/users', '/site-admin/website-identities', '/site-admin/portal-settings'];

it('mengizinkan kontributor mengelola berita tetapi tidak data pribadi warga', function () use ($khususSuperAdmin) {
    $this->actingAs(penggunaPeran(UserRole::Contributor));

    $this->get('/site-admin')->assertOk();
    $this->get('/site-admin/posts')->assertOk();
    $this->get('/site-admin/posts/create')->assertOk();
    foreach ([...$khususSuperAdmin, '/site-admin/dynamic-pages', '/site-admin/website-menus'] as $url) {
        expect($this->get($url)->status())->toBe(403, "Kontributor seharusnya ditolak di {$url}");
    }
});

it('mengizinkan editor mengelola halaman dan menu tetapi tidak data pribadi warga', function () use ($khususSuperAdmin) {
    $this->actingAs(penggunaPeran(UserRole::Editor));

    $this->get('/site-admin/posts')->assertOk();
    $this->get('/site-admin/dynamic-pages')->assertOk();
    $this->get('/site-admin/website-menus')->assertOk();
    foreach ($khususSuperAdmin as $url) {
        expect($this->get($url)->status())->toBe(403, "Editor seharusnya ditolak di {$url}");
    }
});

it('mengizinkan super admin membuka semua modul sensitif', function () use ($khususSuperAdmin) {
    $this->actingAs(penggunaPeran(UserRole::SuperAdmin));

    foreach ($khususSuperAdmin as $url) {
        expect($this->get($url)->status())->toBe(200, "Super admin seharusnya bisa membuka {$url}");
    }
});
