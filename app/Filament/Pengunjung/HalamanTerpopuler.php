<?php

namespace App\Filament\Pengunjung;

use App\Models\PageView;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\DB;

/** Daftar halaman yang paling sering dibuka, dikelompokkan per alamat. */
class HalamanTerpopuler extends TableWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = 'full';

    private const URUTAN = ['views', 'unik', 'terakhir', 'path'];

    public function table(Table $table): Table
    {
        return $table
            ->heading('Halaman yang paling sering dibuka')
            ->description('Klik ikon panah untuk membuka halaman di situs.')
            ->records(function (?string $search, ?string $sortColumn, ?string $sortDirection, int $page, int $recordsPerPage) {
                $mulai = PageView::mulaiPeriode($this->pageFilters['periode'] ?? '30');
                $kolom = in_array($sortColumn, self::URUTAN, true) ? $sortColumn : 'views';
                $arah = $sortDirection === 'asc' ? 'asc' : 'desc';

                return DB::table('page_views')
                    ->when($mulai, fn ($q) => $q->where('viewed_at', '>=', $mulai))
                    ->when(filled($search), fn ($q) => $q->where(fn ($q) => $q
                        ->where('path', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")))
                    ->selectRaw('path, MAX(title) as title, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as unik, MAX(viewed_at) as terakhir')
                    ->groupBy('path')
                    ->orderBy($kolom, $arah)
                    ->paginate($recordsPerPage, ['*'], 'page', $page)
                    ->through(fn ($r) => ['__key' => md5($r->path), ...(array) $r]);
            })
            ->columns([
                TextColumn::make('title')
                    ->label('Halaman')
                    ->description(fn (array $record) => $record['path'])
                    ->placeholder('(tanpa judul)')
                    ->wrap(),
                TextColumn::make('views')
                    ->label('Kunjungan')
                    ->numeric(thousandsSeparator: '.')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('unik')
                    ->label('Pengunjung unik')
                    ->numeric(thousandsSeparator: '.')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('terakhir')
                    ->label('Terakhir dibuka')
                    ->since()
                    ->dateTimeTooltip('d M Y H:i')
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('buka')
                    ->label('')
                    ->tooltip('Buka di situs')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (array $record) => url($record['path']))
                    ->openUrlInNewTab(),
            ])
            ->searchable()
            ->searchPlaceholder('Cari alamat atau judul')
            ->defaultSort('views', 'desc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum ada kunjungan tercatat')
            ->emptyStateDescription('Data muncul setelah ada pengunjung membuka halaman situs.');
    }
}
