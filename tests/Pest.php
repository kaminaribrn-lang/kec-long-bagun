<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/*
|--------------------------------------------------------------------------
| Data contoh untuk modul admin
|--------------------------------------------------------------------------
*/

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Satu baris contoh untuk modul yang tidak diisi seeder: kolom wajib diisi nilai sesuai tipenya,
 * supaya halaman ubah/lihat modul itu ikut dibuka.
 */
function isiContoh(string $model): ?\Illuminate\Database\Eloquent\Model
{
    $tabel = (new $model)->getTable();
    $isi = [];
    foreach (\Illuminate\Support\Facades\Schema::getColumns($tabel) as $kolom) {
        if ($kolom['auto_increment'] || $kolom['nullable'] || $kolom['default'] !== null) {
            continue;
        }
        $tipe = strtolower($kolom['type_name']);
        $isi[$kolom['name']] = match (true) {
            str_contains($tipe, 'int') => Str::endsWith($kolom['name'], '_id') ? idInduk($kolom['name']) : 1,
            str_contains($tipe, 'date') || str_contains($tipe, 'time') => now(),
            str_contains($tipe, 'bool') => true,
            default => 'contoh-' . Str::random(6),
        };
    }
    if (\Illuminate\Support\Facades\Schema::hasColumn($tabel, 'created_at')) {
        $isi += ['created_at' => now(), 'updated_at' => now()];
    }
    try {
        $id = \Illuminate\Support\Facades\DB::table($tabel)->insertGetId($isi);
    } catch (\Throwable $e) {
        fwrite(STDERR, "\n  Tidak bisa membuat contoh {$model}: " . Str::limit($e->getMessage(), 160));
        return null;
    }

    return $model::query()->find($id);
}

/** Id baris induk untuk kolom relasi (mis. ppid_id → tabel ppids); dibuat bila tabelnya masih kosong. */
function idInduk(string $kolom): int
{
    $tabel = Str::plural(Str::beforeLast($kolom, '_id'));
    if (! \Illuminate\Support\Facades\Schema::hasTable($tabel)) {
        return User::first()->id;
    }
    $model = collect(get_declared_classes())->merge(array_map(fn ($f) => 'App\\Models\\' . basename($f, '.php'), glob(app_path('Models/*.php'))))
        ->first(fn ($c) => is_subclass_of($c, \Illuminate\Database\Eloquent\Model::class) && (new $c)->getTable() === $tabel);

    return \Illuminate\Support\Facades\DB::table($tabel)->value('id') ?? ($model ? isiContoh($model)?->getKey() : null) ?? 1;
}

