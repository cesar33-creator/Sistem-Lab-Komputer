<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProgramStudiResource\Pages;
use App\Models\ProgramStudi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;


class ProgramStudiResource extends Resource
{
    protected static ?string $model = ProgramStudi::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationLabel = 'Program Studi';
    protected static ?string $modelLabel = 'Program Studi';
    protected static ?string $pluralModelLabel = 'Program Studi';
    protected static ?string $navigationGroup = 'Laboratorium';

    public static function getGloballySearchableAttributes(): array
    {
        return ['nama_prodi'];
    }

    public static function getGlobalSearchResultTitle($record): string
    {
        return $record -> nama_prodi;
    }


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_prodi')
                ->label('Nama Program Studi')
                ->required()
                ->placeholder('Masukkan Nama Program Studi')
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_prodi')
                ->label('Nama Program Studi')
                ->searchable()
                ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('nama_prodi')
                ->label('Program Studi')
                ->options(
                        ProgramStudi::query()->pluck('nama_prodi', 'nama_prodi')
                    )
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Program Studi'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Program Studi'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    // public static function canViewAny(): bool
    // {
    //     // Hanya admin (guard web) dan dosen yang bisa melihat & mengakses menu ini
    //     return Auth::guard('web')->check() || Auth::guard('dosen')->check();
    // }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProgramStudis::route('/'),
            'create' => Pages\CreateProgramStudi::route('/create'),
            'edit' => Pages\EditProgramStudi::route('/{record}/edit'),
        ];
    }
}
