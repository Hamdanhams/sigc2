<?php

namespace App\Filament\Resources\RekonsiliasiDokumenResource\Pages;

use App\Filament\Resources\RekonsiliasiDokumenResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRekonsiliasiDokumens extends ListRecords
{
    protected static string $resource = RekonsiliasiDokumenResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
