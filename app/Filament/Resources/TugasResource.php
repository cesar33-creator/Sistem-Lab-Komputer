<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TugasResource\Pages;
use App\Models\Tugas;
use Filament\Facades\Filament;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TugasResource extends Resource
{
    protected static ?string $model = Tugas::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    public static function getNavigationLabel(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 'Tugas Praktikum',
            'dosen' => 'Tugas',
            default => 'Tugas',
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
            'mahasiswa' => 2,
            'dosen' => 1,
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
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Tugas'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Tugas'),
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
            'index' => Pages\ListTugas::route('/'),
        ];
    }
}
