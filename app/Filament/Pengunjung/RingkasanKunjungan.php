<?php

namespace App\Filament\Pengunjung;

use App\Models\PageView;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanKunjungan extends StatsOverviewWidget
{
    use InteractsWithPageFilters;

    protected ?string $pollingInterval = '60s';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $periode = $this->pageFilters['periode'] ?? '30';
        $label = PageView::PERIODE[$periode] ?? PageView::PERIODE['30'];
        $q = fn () => PageView::query()->periode($periode);
        $angka = fn (int $n) => number_format($n, 0, ',', '.');

        $views = $q()->count();
        $pengunjung = $q()->distinct()->count('visitor_hash');
        $halaman = $q()->distinct()->count('path');

        return [
            Stat::make('Total kunjungan', $angka($views))
                ->description($label)
                ->descriptionIcon('heroicon-m-eye')
                ->color('primary'),
            Stat::make('Pengunjung unik', $angka($pengunjung))
                ->description('Dihitung per perangkat per hari')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('success'),
            Stat::make('Halaman dibuka', $angka($halaman))
                ->description('Jumlah alamat berbeda')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('warning'),
            Stat::make('Total sepanjang waktu', $angka(PageView::count()))
                ->description('Hari ini: '.$angka(PageView::where('viewed_at', '>=', today())->count()))
                ->descriptionIcon('heroicon-m-globe-alt')
                ->color('gray'),
        ];
    }
}
