<?php

namespace App\Filament\Pengunjung;

use App\Models\PageView;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

class SumberDanPerangkat extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.pengunjung.sumber-dan-perangkat';

    protected int | string | array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $periode = $this->pageFilters['periode'] ?? '30';
        $total = max(1, PageView::query()->periode($periode)->count());

        $sumber = PageView::query()->periode($periode)
            ->selectRaw("COALESCE(referrer_host, '') as host, COUNT(*) as jumlah")
            ->groupBy('host')
            ->orderByDesc('jumlah')
            ->limit(8)
            ->get()
            ->map(fn ($r) => [
                'label' => $r->host === '' ? 'Langsung / dari situs sendiri' : $r->host,
                'jumlah' => (int) $r->jumlah,
                'persen' => round($r->jumlah / $total * 100, 1),
            ]);

        $perangkat = PageView::query()->periode($periode)
            ->selectRaw('device, COUNT(*) as jumlah')
            ->groupBy('device')
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($r) => [
                'label' => PageView::DEVICE[$r->device] ?? $r->device,
                'jumlah' => (int) $r->jumlah,
                'persen' => round($r->jumlah / $total * 100, 1),
            ]);

        return compact('sumber', 'perangkat');
    }
}
