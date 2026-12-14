<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('path', 512);
            $table->string('title', 255)->nullable();
            $table->string('route_name', 100)->nullable();
            $table->string('referrer_host', 191)->nullable();
            $table->string('device', 10)->default('desktop');
            // Hash harian dari IP + browser; IP asli tidak disimpan.
            $table->char('visitor_hash', 64);
            $table->timestamp('viewed_at')->useCurrent();

            $table->index('viewed_at');
            $table->index(['path', 'viewed_at']);
            $table->index(['visitor_hash', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
