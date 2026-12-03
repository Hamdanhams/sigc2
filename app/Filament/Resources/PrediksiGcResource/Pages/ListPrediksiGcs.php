<?php

namespace App\Filament\Resources\PrediksiGcResource\Pages;

use App\Filament\Resources\PrediksiGcResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrediksiGcs extends ListRecords
{
    protected static string $resource = PrediksiGcResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
