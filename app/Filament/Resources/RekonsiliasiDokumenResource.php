<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RekonsiliasiDokumenResource\Pages;
use App\Models\RekonsiliasiDokumen;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RekonsiliasiDokumenResource extends Resource
{
    protected static ?string $model = RekonsiliasiDokumen::class;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static ?string $modelLabel = 'Dokumen Rekonsiliasi';

    protected static ?string $pluralModelLabel = 'Dokumen Rekonsiliasi';

    protected static ?string $navigationLabel = 'Rekonsiliasi (PDF)';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('periode')
                    ->label('Periode')
                    ->options(RekonsiliasiDokumen::PERIODE)
                    ->required(),
                Forms\Components\TextInput::make('judul')
                    ->label('Nama file')
                    ->placeholder('Contoh: Rekonsiliasi W-40')
                    ->required()
                    ->maxLength(255),
                Forms\Components\FileUpload::make('file_pdf')
                    ->label('File PDF')
                    ->disk('local')
                    ->directory('rekonsiliasi_pdf')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(51200)
                    ->helperText('Maksimal 50 MB. Mengganti file otomatis menghapus file lama.')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('periode')
                    ->label('Periode')
                    ->badge()
                    ->formatStateUsing(fn($state) => RekonsiliasiDokumen::PERIODE[$state] ?? $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('judul')->label('Nama file')->searchable(),
                Tables\Columns\TextColumn::make('ukuran')
                    ->label('Ukuran')
                    ->formatStateUsing(fn($state) => $state ? number_format($state / 1048576, 2, ',', '.') . ' MB' : '-'),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i', 'Asia/Makassar')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periode')->options(RekonsiliasiDokumen::PERIODE),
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
            'index' => Pages\ListRekonsiliasiDokumens::route('/'),
            'create' => Pages\CreateRekonsiliasiDokumen::route('/create'),
            'edit' => Pages\EditRekonsiliasiDokumen::route('/{record}/edit'),
        ];
    }
}
