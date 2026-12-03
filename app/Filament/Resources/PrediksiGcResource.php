<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PrediksiGcResource\Pages;
use App\Models\PrediksiGc;
use App\Services\PrediksiGcService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class PrediksiGcResource extends Resource
{
    protected static ?string $model = PrediksiGc::class;

    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';

    protected static ?string $navigationLabel = 'Prediksi GC';

    protected static ?string $modelLabel = 'Prediksi GC';

    protected static ?string $pluralModelLabel = 'Prediksi GC';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('bulan')
                    ->label('Bulan')
                    // Bulan data lama (di luar 24 bulan) tetap bisa tampil saat diedit.
                    ->options(fn(?PrediksiGc $record) => PrediksiGcService::opsiBulan()
                        + ($record ? [$record->bulan => PrediksiGcService::labelBulan($record->bulan)] : []))
                    ->default(now('Asia/Makassar')->startOfMonth()->subMonthNoOverflow()->toDateString())
                    ->live()
                    ->required(),
                Forms\Components\Select::make('personil_id')
                    ->label('Nama Personil')
                    ->relationship('personil', 'nama')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn(Unique $rule, Get $get) => $rule->where('bulan', $get('bulan')),
                    )
                    ->validationMessages(['unique' => 'Personil ini sudah punya data di bulan tersebut. Edit data yang sudah ada.']),
                Forms\Components\TextInput::make('jumlah_data')
                    ->label('Jumlah data')
                    ->integer()
                    ->minValue(1)
                    ->maxValue(1000000)
                    ->live(onBlur: true)
                    ->required(),
                Forms\Components\TextInput::make('jumlah_sesuai')
                    ->label('Jumlah yang sesuai')
                    ->integer()
                    ->minValue(0)
                    ->lte('jumlah_data')
                    ->live(onBlur: true)
                    ->required()
                    ->validationMessages(['lte' => 'Jumlah yang sesuai tidak boleh melebihi jumlah data.']),
                Forms\Components\Placeholder::make('ringkasan')
                    ->label('Hasil')
                    ->content(function (Get $get) {
                        $data = (int) $get('jumlah_data');
                        $sesuai = (int) $get('jumlah_sesuai');

                        if ($data < 1 || $sesuai < 0 || $sesuai > $data) {
                            return '-';
                        }

                        return 'Tidak sesuai: ' . ($data - $sesuai) . ' · Kesesuaian: '
                            . str_replace('.', ',', (string) PrediksiGcService::persentase($sesuai, $data)) . '%';
                    }),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('bulan', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('bulan')
                    ->label('Bulan')
                    ->formatStateUsing(fn($state) => PrediksiGcService::labelBulan($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('personil.nama')->label('Nama Personil')->searchable(),
                Tables\Columns\TextColumn::make('jumlah_data')->label('Data')->sortable(),
                Tables\Columns\TextColumn::make('jumlah_sesuai')->label('Sesuai')->sortable(),
                Tables\Columns\TextColumn::make('jumlah_tidak_sesuai')->label('Tidak sesuai'),
                Tables\Columns\TextColumn::make('persentase')
                    ->label('Kesesuaian')
                    ->formatStateUsing(fn($state) => str_replace('.', ',', (string) $state) . '%'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('bulan')->options(fn() => PrediksiGcService::opsiBulan()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrediksiGcs::route('/'),
            'create' => Pages\CreatePrediksiGc::route('/create'),
            'edit' => Pages\EditPrediksiGc::route('/{record}/edit'),
        ];
    }
}
