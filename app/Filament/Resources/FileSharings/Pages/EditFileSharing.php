<?php

namespace App\Filament\Resources\FileSharings\Pages;

use App\Filament\Resources\FileSharings\FileSharingResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditFileSharing extends EditRecord
{
    protected static string $resource = FileSharingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /** Kolom is_public ditampilkan sebagai pilihan "Tingkat Akses". */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['access_level'] = ! empty($data['is_public']) ? 'public' : 'restricted';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['is_public'] = ($data['access_level'] ?? 'restricted') === 'public';
        unset($data['access_level'], $data['share_link'], $data['share_token']);

        return $data;
    }
}
