<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NilaiResource\Pages;
use App\Models\Nilai;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;


class NilaiResource extends Resource
{
    protected static ?string $model = Nilai::class;
    protected static ?string $navigationIcon = 'heroicon-o-circle-stack';

    public static function getNavigationLabel(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 'Nilai Praktikum',
            'dosen' => 'Nilai',
            default => 'Nilai',
        };
    }

    public static function getNavigationGroup(): ?string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 'Praktikum',
            'dosen' => 'Perkuliahan',
            default => 'Perkuliahan',
        };
    }

    public static function getNavigationSort(): ?int
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 3,
            'dosen' => 3,
            default => 10,
        };
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::getCurrentPanel()?->getId() !== 'admin';
    }

    public static function canViewAny(): bool
    {
        return Filament::getCurrentPanel()?->getId() !== 'admin';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNilais::route('/'),
            'create' => Pages\CreateNilai::route('/create'),
            'edit' => Pages\EditNilai::route('/{record}/edit'),
        ];
    }
}
