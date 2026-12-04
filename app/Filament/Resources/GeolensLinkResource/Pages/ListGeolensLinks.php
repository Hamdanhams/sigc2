<?php

namespace App\Filament\Resources\GeolensLinkResource\Pages;

use App\Filament\Resources\GeolensLinkResource;
use App\Services\GeolensLinkService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListGeolensLinks extends ListRecords
{
    protected static string $resource = GeolensLinkResource::class;

    /** Kolom "Link tim" di atas tabel link sebar. */
    public function getSubheading(): string|Htmlable|null
    {
        return view('filament.link-tim-geolens', ['link' => app(GeolensLinkService::class)->linkTim()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('gantiLinkTim')
                ->label('Ganti Link Tim')
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Link tim yang lama langsung tidak bisa dibuka. Anda perlu membagikan link baru ke tim.')
                ->action(function () {
                    app(GeolensLinkService::class)->gantiLinkTim();
                    Notification::make()->success()->title('Link tim diganti')->send();
                }),
            Actions\Action::make('buatSebar')
                ->label('Buat Link Sebar')
                ->icon('heroicon-o-plus')
                ->form([
                    Forms\Components\TextInput::make('keterangan')
                        ->label('Keterangan')
                        ->placeholder('Mis. untuk tim survei')
                        ->maxLength(255),
                    GeolensLinkResource::fieldHari(),
                ])
                ->action(function (array $data) {
                    app(GeolensLinkService::class)->buatSebar($data['keterangan'] ?? null, (int) $data['hari']);
                    Notification::make()->success()->title('Link dibuat. Klik link di tabel untuk menyalin.')->send();
                }),
        ];
    }
}
