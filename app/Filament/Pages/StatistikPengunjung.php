<?php

namespace App\Filament\Pages;

use App\Filament\Pengunjung\HalamanTerpopuler;
use App\Filament\Pengunjung\GrafikKunjungan;
use App\Filament\Pengunjung\KunjunganTerbaru;
use App\Filament\Pengunjung\RingkasanKunjungan;
use App\Filament\Pengunjung\SumberDanPerangkat;
use App\Models\PageView;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;

/**
 * Statistik kunjungan situs publik dari tabel page_views (dicatat TrackPageView).
 */
class StatistikPengunjung extends Page
{
    use HasFiltersForm;

    protected static ?string $title = 'Statistik Pengunjung';

    protected static ?string $navigationLabel = 'Statistik Pengunjung';

    protected static ?string $slug = 'statistik-pengunjung';

    protected static ?int $navigationSort = 1;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-chart-bar';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Website';
    }

    public function getSubheading(): ?string
    {
        return 'Halaman publik yang dibuka pengunjung. Admin yang sedang login, bot, dan mesin pencari tidak dihitung.';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('periode')
                ->label('Periode')
                ->options(PageView::PERIODE)
                ->default('30')
                ->selectablePlaceholder(false),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('filtersForm'),
            Grid::make(2)->schema(fn (): array => $this->getWidgetsSchemaComponents([
                RingkasanKunjungan::class,
                GrafikKunjungan::class,
                SumberDanPerangkat::class,
                HalamanTerpopuler::class,
                KunjunganTerbaru::class,
            ])),
        ]);
    }
}
