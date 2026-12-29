<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AbsensiResource\Pages;
use App\Models\Absensi;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class AbsensiResource extends Resource
{
    protected static ?string $model = Absensi::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $pluralModelLabel = 'Absensi';
    protected static ?string $modelLabel = 'Absensi';

    public static function getNavigationLabel(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 'Absensi Praktikum',
            'dosen' => 'Absensi',
            default => 'Absensi',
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
            'dosen' => 5,
            default => 10,
        };
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nim')
                    ->label('NIM')
                    ->required()
                    ->maxLength(30),

                Forms\Components\Select::make('status')
                    ->label('Status Kehadiran')
                    ->options([
                        'Hadir' => 'Hadir',
                        'Izin' => 'Izin',
                        'Sakit' => 'Sakit',
                        'Alpha' => 'Alpha',
                    ])
                    ->default('Hadir')
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $set('progres', $state === 'Hadir' ? 10 : 0);
                    })
                    ->required(),

                Forms\Components\TextInput::make('progres')
                    ->label('Progres (%)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->default(10)
                    ->readOnly()
                    ->dehydrated(),

                Forms\Components\DateTimePicker::make('tenggat')
                    ->label('Tenggat'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nim')
                    ->label('NIM')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->sortable()
                    ->badge()
                    ->color(fn (?string $state): string => match (strtolower((string) $state)) {
                        'hadir' => 'success',
                        'izin' => 'info',
                        'sakit' => 'warning',
                        'alpha', 'alfa' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('progres')
                    ->label('Progres')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => ($state ?? 0) . '%')
                    ->description(function ($record): HtmlString {
                        $progres = max(0, min(100, (int) ($record->progres ?? 0)));
                        $barColor = $progres >= 75 ? '#16a34a' : '#dc2626';

                        return new HtmlString(
                            '<div style="width: 6rem; height: 6px; border-radius: 9999px; background-color: #e5e7eb; overflow: hidden; margin-top: 4px;">' .
                                '<div style="width: ' . $progres . '%; height: 100%; border-radius: 9999px; background-color: ' . $barColor . ';"></div>' .
                            '</div>'
                        );
                    }),

                Tables\Columns\TextColumn::make('tenggat')
                    ->label('Tenggat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Kehadiran')
                    ->options([
                        'Hadir' => 'Hadir',
                        'Izin' => 'Izin',
                        'Sakit' => 'Sakit',
                        'Alpha' => 'Alpha',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Absensi'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Absensi'),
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
            'index' => Pages\ListAbsensis::route('/'),
            'rekap'  => Pages\RekapAbsensi::route('/rekap'),
            // 'create' => Pages\CreateAbsensi::route('/create'),
            // 'edit' => Pages\EditAbsensi::route('/{record}/edit'),
        ];
    }
}