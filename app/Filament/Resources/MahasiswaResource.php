<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MahasiswaResource\Pages;
use App\Models\Kelas;
use App\Models\Mahasiswa;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class MahasiswaResource extends Resource
{
    protected static ?string $model = Mahasiswa::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $modelLabel = 'Management Mahasiswa';

    protected static ?string $pluralModelLabel = 'Management Mahasiswa';

    protected static ?string $navigationLabel = 'Management Mahasiswa';

    protected static ?string $navigationGroup = 'Manajemen';

    public static function getGloballySearchableAttributes(): array
    {
        return ['nim', 'nama_lengkap', 'programStudi.nama_prodi'];
    }

    public static function getGlobalSearchResultTitle(Model $record): string
    {
        $namaProdi = $record->programStudi?->nama_prodi ?? '-';

        return "{$record->nim} - {$record->nama_lengkap} ({$namaProdi})";
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nim')
                    ->label('NIM')
                    ->required()
                    ->maxLength(30)
                    ->placeholder('Masukkan NIM')
                    ->disabledOn('edit'),

                Forms\Components\TextInput::make('nama_lengkap')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(150)
                    ->placeholder('Nama lengkap mahasiswa'),

                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(150)
                    ->placeholder('nama@student.ukri.ac.id'),

                Forms\Components\Select::make('id_prodi')
                    ->label('Program Studi')
                    ->relationship('programStudi', 'nama_prodi')
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\TextInput::make('no_hp')
                    ->label('No. HP')
                    ->tel()
                    ->maxLength(25)
                    ->placeholder('08XXXXXXXXXX'),

                Forms\Components\TextInput::make('angkatan')
                    ->label('Angkatan')
                    ->numeric()
                    ->required()
                    ->placeholder('Contoh: 2025'),

                Forms\Components\Select::make('semester')
                    ->label('Semester')
                    ->options([
                        '1' => 'Semester 1',
                        '2' => 'Semester 2',
                        '3' => 'Semester 3',
                        '4' => 'Semester 4',
                        '5' => 'Semester 5',
                        '6' => 'Semester 6',
                        '7' => 'Semester 7',
                        '8' => 'Semester 8',
                    ])
                    ->required()
                    ->native(false),

                Forms\Components\Select::make('id_kelas')
                    ->label('Kelas')
                    ->relationship('kelas', 'nama_kelas', modifyQueryUsing: fn (Builder $query) => $query->with('programStudi'))
                    ->getOptionLabelFromRecordUsing(fn (Kelas $record): string => $record->getLabelWithProgramStudi())
                    ->searchable()
                    ->preload()
                    ->required(),

                Forms\Components\Select::make('nidn_wali')
                    ->label('Dosen Wali')
                    ->relationship('dosenWali', 'nama_dosen')
                    ->searchable()
                    ->preload()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_lengkap')
                    ->label('Mahasiswa')
                    ->description(fn (Model $record): string => 'NIM ' . $record->nim)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('programStudi.nama_prodi')
                    ->label('Program Studi')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('angkatan')
                    ->label('Angkatan')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_progres')
                    ->label('Kehadiran')
                    ->state(fn (Model $record): string => ($record->total_progres ?? 0) . '%')
                    ->description(function (Model $record): HtmlString {
                        $progres = min(100, max(0, (float) ($record->total_progres ?? 0)));
                        $statusUjian = (string) ($record->status_ujian ?? ($progres >= 75 ? 'Layak Ujian' : 'Tidak Layak Ujian'));
                        $barColor = str_contains($statusUjian, 'Layak Ujian') && ! str_contains($statusUjian, 'Tidak')
                            ? '#16a34a'
                            : '#dc2626';
                        $infoUjian = e($statusUjian);

                        return new HtmlString(
                            '<div style="width: 6rem; height: 6px; border-radius: 9999px; background-color: #e5e7eb; overflow: hidden; margin-top: 4px;">' .
                                '<div style="width: ' . $progres . '%; height: 100%; border-radius: 9999px; background-color: ' . $barColor . ';"></div>' .
                            '</div>' .
                            '<div style="font-size: 11px; color: #6b7280; margin-top: 4px;">' . $infoUjian . '</div>'
                        );
                    }),

                Tables\Columns\TextColumn::make('nilai')
                    ->label('Nilai')
                    ->formatStateUsing(function (Model $record): string {
                        $nilai = $record->nilai ?? '-';
                        $grade = $record->grade ?? null;

                        return $grade ? "{$nilai} • {$grade}" : (string) $nilai;
                    })
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('id_prodi')
                    ->label('Program Studi')
                    ->relationship('programStudi', 'nama_prodi')
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('angkatan')
                    ->label('Angkatan')
                    ->options([
                        '2022' => '2022',
                        '2023' => '2023',
                        '2024' => '2024',
                        '2025' => '2025',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Mahasiswa'),

            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Mahasiswa')
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function canCreate(): bool
    {
        return true;
    }

    public static function canEdit(Model $record): bool
    {
        return true;
    }

    public static function canDelete(Model $record): bool
    {
        return true;
    }

    public static function canDeleteAny(): bool
    {
        return true;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMahasiswas::route('/'),
            'create' => Pages\CreateMahasiswa::route('/create'),
            'edit' => Pages\EditMahasiswa::route('/{record}/edit'),
        ];
    }
}