<?php

namespace App\Filament\Pengunjung;

use App\Models\PageView;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GrafikKunjungan extends ChartWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = '60s';

    public function getHeading(): ?string
    {
        return 'Tren kunjungan';
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $periode = $this->pageFilters['periode'] ?? '30';
        $mulai = PageView::mulaiPeriode($periode);

        // Hari ini dipecah per jam, periode panjang per bulan, sisanya per hari.
        if ($periode === 'hari_ini') {
            return $this->seri(
                'HOUR(viewed_at)',
                $mulai,
                collect(range(0, now()->hour))->mapWithKeys(fn ($j) => [$j => sprintf('%02d:00', $j)]),
            );
        }

        if (in_array($periode, ['365', 'semua'], true)) {
            $awal = ($mulai ?? Carbon::parse(PageView::min('viewed_at') ?? now()))->copy()->startOfMonth();
            $label = collect();
            for ($b = $awal->copy(); $b <= now(); $b->addMonth()) {
                $label[$b->format('Y-m')] = $b->translatedFormat('M Y');
            }

            return $this->seri("DATE_FORMAT(viewed_at, '%Y-%m')", $mulai, $label);
        }

        $label = collect();
        for ($h = $mulai->copy(); $h <= today(); $h->addDay()) {
            $label[$h->toDateString()] = $h->translatedFormat('d M');
        }

        return $this->seri('DATE(viewed_at)', $mulai, $label);
    }

    /** @param \Illuminate\Support\Collection<string|int, string> $label kunci = nilai grup, nilai = teks sumbu */
    private function seri(string $grup, ?Carbon $mulai, $label): array
    {
        $baris = PageView::query()
            ->when($mulai, fn ($q) => $q->where('viewed_at', '>=', $mulai))
            ->selectRaw($grup.' as g, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as unik')
            ->groupBy('g')
            ->get()
            ->keyBy(fn ($r) => (string) $r->g);

        return [
            'datasets' => [
                [
                    'label' => 'Kunjungan',
                    'data' => $label->keys()->map(fn ($k) => (int) ($baris[(string) $k]->views ?? 0))->values()->all(),
                    'borderColor' => '#059669',
                    'backgroundColor' => 'rgba(5, 150, 105, 0.12)',
                    'fill' => 'start',
                    'tension' => 0.3,
                ],
                [
                    'label' => 'Pengunjung unik',
                    'data' => $label->keys()->map(fn ($k) => (int) ($baris[(string) $k]->unik ?? 0))->values()->all(),
                    'borderColor' => '#2563eb',
                    'backgroundColor' => 'transparent',
                    'tension' => 0.3,
                ],
            ],
            'labels' => $label->values()->all(),
        ];
    }
}
