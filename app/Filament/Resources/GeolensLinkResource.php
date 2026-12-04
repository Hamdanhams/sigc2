<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GeolensLinkResource\Pages;
use App\Models\GeolensLink;
use App\Services\GeolensLinkService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Link web GeoLens. Tabel berisi link sebar; link tim tetap tampil di atasnya (lihat halaman daftar). */
class GeolensLinkResource extends Resource
{
    protected static ?string $model = GeolensLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Link GeoLens';

    protected static ?string $modelLabel = 'Link Sebar';

    protected static ?string $pluralModelLabel = 'Link GeoLens';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('jenis', 'sebar');
    }

    public static function fieldHari(): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make('hari')
            ->label('Masa aktif (hari)')
            ->numeric()
            ->integer()
            ->minValue(1)
            ->maxValue(90)
            ->default(GeolensLinkService::HARI_BAWAAN)
            ->required();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading('Link sebar (berbatas waktu)')
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('Belum ada link sebar')
            ->emptyStateDescription('Tekan "Buat Link Sebar" untuk membuat link yang bisa dibagikan.')
            ->columns([
                Tables\Columns\TextColumn::make('keterangan')->placeholder('-')->searchable(),
                Tables\Columns\TextColumn::make('url')
                    ->label('Link (klik untuk menyalin)')
                    ->state(fn(GeolensLink $record) => $record->url)
                    ->copyable()
                    ->copyMessage('Link disalin'),
                Tables\Columns\TextColumn::make('status')
                    ->state(fn(GeolensLink $record) => $record->status)
                    ->badge()
                    ->formatStateUsing(fn(string $state) => ucfirst($state))
                    ->color(fn(string $state) => match ($state) {
                        'aktif' => 'success',
                        'kedaluwarsa' => 'gray',
                        default => 'danger',
                    }),
                Tables\Columns\TextColumn::make('berlaku_sampai')
                    ->label('Berlaku sampai (WITA)')
                    ->dateTime('d M Y H:i', 'Asia/Makassar'),
                Tables\Columns\TextColumn::make('jumlah_dibuka')->label('Dibuka')->suffix(' kali'),
                Tables\Columns\TextColumn::make('terakhir_dibuka')
                    ->label('Terakhir dibuka')
                    ->dateTime('d M H:i', 'Asia/Makassar')
                    ->placeholder('-'),
            ])
            ->actions([
                Tables\Actions\Action::make('perpanjang')
                    ->icon('heroicon-o-clock')
                    ->iconButton()
                    ->tooltip('Perpanjang')
                    ->form([self::fieldHari()])
                    ->modalDescription('Masa aktif ditambahkan. Link yang sudah kedaluwarsa atau dimatikan hidup kembali.')
                    ->action(function (GeolensLink $record, array $data) {
                        app(GeolensLinkService::class)->perpanjang($record, (int) $data['hari']);
                        Notification::make()->success()->title('Link diperpanjang')->send();
                    }),
                Tables\Actions\Action::make('matikan')
                    ->icon('heroicon-o-no-symbol')
                    ->iconButton()
                    ->tooltip('Matikan')
                    ->color('danger')
                    ->visible(fn(GeolensLink $record) => $record->status === 'aktif')
                    ->requiresConfirmation()
                    ->modalDescription('Link langsung tidak bisa dibuka lagi.')
                    ->action(function (GeolensLink $record) {
                        app(GeolensLinkService::class)->matikan($record);
                        Notification::make()->success()->title('Link dimatikan')->send();
                    }),
                Tables\Actions\DeleteAction::make()->iconButton()->tooltip('Hapus'),
            ]);
    }

    public static function canCreate(): bool
    {
        return false; // lewat tombol "Buat Link Sebar"
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListGeolensLinks::route('/')];
    }
}
