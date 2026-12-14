<?php

namespace App\Filament\Pengunjung;

use App\Models\PageView;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

/** Log setiap kunjungan, terbaru di atas, untuk dicek satu per satu. */
class KunjunganTerbaru extends TableWidget
{
    use InteractsWithPageFilters;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Riwayat kunjungan')
            ->description('Setiap halaman yang dibuka, terbaru di atas.')
            ->query(fn () => PageView::query()->periode($this->pageFilters['periode'] ?? '30'))
            ->columns([
                TextColumn::make('viewed_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),
                TextColumn::make('title')
                    ->label('Halaman')
                    ->description(fn (PageView $record) => $record->path)
                    ->placeholder('(tanpa judul)')
                    ->searchable(['title', 'path'])
                    ->url(fn (PageView $record) => url($record->path), shouldOpenInNewTab: true)
                    ->wrap(),
                TextColumn::make('referrer_host')
                    ->label('Sumber')
                    ->placeholder('Langsung'),
                TextColumn::make('device')
                    ->label('Perangkat')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => PageView::DEVICE[$state] ?? $state),
                TextColumn::make('visitor_hash')
                    ->label('ID pengunjung')
                    ->formatStateUsing(fn (string $state) => substr($state, 0, 8))
                    ->tooltip('Kode acak per perangkat per hari; IP tidak disimpan')
                    ->fontFamily('mono')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('device')
                    ->label('Perangkat')
                    ->options(PageView::DEVICE),
            ])
            ->defaultSort('viewed_at', 'desc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading('Belum ada kunjungan tercatat');
    }
}
