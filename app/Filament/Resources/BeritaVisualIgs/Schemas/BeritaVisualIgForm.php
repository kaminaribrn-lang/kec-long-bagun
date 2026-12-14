<?php

namespace App\Filament\Resources\BeritaVisualIgs\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BeritaVisualIgForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('Judul / Keterangan'))
                    ->placeholder(__('Opsional'))
                    ->maxLength(255)
                    ->helperText(__('Bisa dikosongkan jika hanya ingin menampilkan gambar.'))
                    ->columnSpanFull(),

                TextInput::make('link')
                    ->label(__('Tautan Instagram'))
                    ->placeholder(__('Opsional'))
                    ->url()
                    ->maxLength(255)
                    ->helperText(__('Bisa dikosongkan jika tidak ada tautan.'))
                    ->columnSpanFull(),

                FileUpload::make('image')
                    ->label(__('Gambar'))
                    ->disk('public')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatios([
                        '1:1',
                    ])
                    ->directory('berita-visual-ig')
                    ->visibility('public')
                    ->maxSize(5120)
                    ->required()
                    ->helperText(__('Tampil sebagai kisi persegi di bagian Media sosial beranda; gunakan rasio 1:1 agar tidak terpotong. Format: JPG, PNG. Maksimal 5MB.'))
                    ->columnSpanFull(),

                TextInput::make('order')
                    ->label(__('Urutan'))
                    ->numeric()
                    ->default(0)
                    ->helperText(__('Semakin kecil angka, semakin awal ditampilkan')),

                Toggle::make('is_active')
                    ->label(__('Aktif'))
                    ->default(true)
                    ->helperText(__('Hanya gambar aktif yang akan ditampilkan di beranda')),
            ])
            ->columns(2);
    }
}
