<?php

namespace App\Filament\Resources\GeolensLinkResource\Pages;

use App\Filament\Resources\GeolensLinkResource;
use App\Services\GeolensLinkService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\Rule;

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
            Actions\Action::make('ubahLinkTim')
                ->label('Ubah Link Tim')
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->modalDescription('Setelah disimpan, link tim yang lama langsung tidak bisa dibuka. Bagikan link baru ke tim.')
                ->fillForm(fn() => ['kode' => app(GeolensLinkService::class)->linkTim()->kode])
                ->form([
                    Forms\Components\TextInput::make('kode')
                        ->label('Akhiran link')
                        ->prefix(url('geolens') . '/')
                        ->helperText('Huruf, angka, dan tanda minus, minimal 6 karakter. Hindari yang mudah ditebak. Tombol di kanan membuat akhiran acak.')
                        ->required()
                        ->minLength(6)
                        ->maxLength(40)
                        ->regex('/^[A-Za-z0-9-]+$/')
                        ->validationMessages([
                            'regex' => 'Hanya huruf, angka, dan tanda minus (tanpa spasi).',
                            'unique' => 'Akhiran itu sudah dipakai link lain.',
                        ])
                        ->rule(fn() => Rule::unique('geolens_links', 'kode')
                            ->ignore(app(GeolensLinkService::class)->linkTim()->id))
                        ->suffixAction(
                            Forms\Components\Actions\Action::make('acak')
                                ->icon('heroicon-o-arrow-path')
                                ->label('Buat acak')
                                ->action(fn(Forms\Set $set) => $set('kode', app(GeolensLinkService::class)->kodeTim()))
                        ),
                ])
                ->action(function (array $data) {
                    app(GeolensLinkService::class)->ubahLinkTim($data['kode']);
                    Notification::make()->success()->title('Link tim disimpan')->send();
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
