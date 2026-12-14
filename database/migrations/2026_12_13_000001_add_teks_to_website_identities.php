<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('website_identities', function (Blueprint $table) {
            // Teks dan tautan halaman depan yang sebelumnya tertulis di tampilan:
            // nama kantor, kode wilayah, kode pos, label beranda, isi footer, popup WhatsApp, dsb.
            // Kunci yang dipakai: lihat App\Support\Situs::teks().
            $table->json('teks')->nullable()->after('akses_diperbarui');
        });
    }

    public function down(): void
    {
        Schema::table('website_identities', function (Blueprint $table) {
            $table->dropColumn('teks');
        });
    }
};
