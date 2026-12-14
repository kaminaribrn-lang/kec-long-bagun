<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Satu baris = satu kali halaman publik dibuka. Dicatat oleh TrackPageView.
 */
class PageView extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public const PERIODE = [
        'hari_ini' => 'Hari ini',
        '7' => '7 hari terakhir',
        '30' => '30 hari terakhir',
        '90' => '90 hari terakhir',
        '365' => '1 tahun terakhir',
        'semua' => 'Semua waktu',
    ];

    public const DEVICE = [
        'desktop' => 'Komputer',
        'mobile' => 'Ponsel',
        'tablet' => 'Tablet',
    ];

    /** Awal periode, atau null untuk "semua waktu". */
    public static function mulaiPeriode(?string $periode): ?Carbon
    {
        return match ($periode) {
            'hari_ini' => today(),
            'semua' => null,
            '7', '90', '365' => today()->subDays((int) $periode - 1),
            default => today()->subDays(29),
        };
    }

    public function scopePeriode(Builder $query, ?string $periode): Builder
    {
        $mulai = static::mulaiPeriode($periode);

        return $mulai ? $query->where('viewed_at', '>=', $mulai) : $query;
    }

    /** Angka untuk footer situs, di-cache 5 menit agar tidak menghitung ulang tiap request. */
    public static function ringkasanFooter(): array
    {
        return Cache::remember('page_views.footer', 300, function () {
            try {
                return [
                    'total' => static::count(),
                    'hari_ini' => static::where('viewed_at', '>=', today())->count(),
                ];
            } catch (\Throwable) {
                return ['total' => 0, 'hari_ini' => 0];
            }
        });
    }
}
