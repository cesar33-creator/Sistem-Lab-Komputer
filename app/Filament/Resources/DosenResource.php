<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DosenResource\Pages;
use App\Models\Dosen;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class DosenResource extends Resource
{
    protected static ?string $model = Dosen::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $modelLabel = 'Management Dosen';
    protected static ?string $pluralModelLabel = 'Management Dosen';
    protected static ?string $navigationLabel = 'Management Dosen';
    protected static ?string $navigationGroup = 'Manajemen';
    public static function getGloballySearchableAttributes(): array
    {
        return ['nidn', 'nama_dosen', 'email'];
    }

    public static function getGlobalSearchResultTitle($record): string
    {
        // Mengambil nama prodi dengan aman agar tidak error jika relasinya null
        $namaProdi = $record->programStudi ? $record->programStudi->nama_prodi : '-';

        return "{$record->nidn} - {$record->nama_dosen} ({$namaProdi})";
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nidn')
                    ->label('NIDN')
                    ->required()
                    ->maxLength(10)
                    ->placeholder('Masukkan 10 digit NIDN')
                    ->disabledOn('edit'),
                Forms\Components\TextInput::make('nama_dosen')
                    ->label('Nama dan Gelar')
                    ->required()
                    ->placeholder('Contoh: Dr. Nama Lengkap, M.Kom'),
                Forms\Components\TextInput::make('email')
                    ->email()
                    ->required()
                    ->placeholder('nama@ukri.ac.id'),
                Forms\Components\TextInput::make('no_hp')
                    ->tel()
                    ->placeholder('08XXXXXXXXXX'),
                Forms\Components\TextInput::make('bidang_keahlian')
                    ->label('Bidang Keahlian')
                    ->maxLength(255)
                    ->placeholder('Contoh: Kecerdasan Buatan'),
                Forms\Components\Select::make('id_prodi')
                    ->relationship('programStudi', 'nama_prodi')
                    ->label('Program Studi')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_dosen')
                    ->label('Dosen Pengampu')
                    ->description(fn ($record): string => 'NIDN ' . $record->nidn)
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('bidang_keahlian')
                    ->label('Bidang Keahlian')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ProgramStudi.nama_prodi')
                    ->label('Program Studi')
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('program_studi')
                    ->label('Program Studi')
                    ->relationship('programStudi', 'nama_prodi'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Dosen'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Dosen'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDosens::route('/'),
            'create' => Pages\CreateDosen::route('/create'),
            'edit' => Pages\EditDosen::route('/{record}/edit'),
        ];
    }
}
