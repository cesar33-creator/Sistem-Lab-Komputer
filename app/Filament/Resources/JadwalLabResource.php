<?php

namespace App\Filament\Resources;

use App\Filament\Resources\JadwalLabResource\Pages;
use App\Models\Dosen;
use App\Models\JadwalLab;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Ruangan;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JadwalLabResource extends Resource
{
    protected static ?string $model = JadwalLab::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    public static function getNavigationLabel(): string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 'Jadwal Lab Praktikum',
            'dosen' => 'Jadwal Lab',
            default => 'Jadwal Lab',
        };
    }

    public static function getNavigationGroup(): ?string
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 'Praktikum',
            'dosen' => 'Perkuliahan',
            default => 'Laboratorium',
        };
    }

    public static function getNavigationSort(): ?int
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'mahasiswa' => 1,
            'dosen' => 2,
            default => 10,
        };
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('id_kelas')
                    ->label('Kelas')
                    ->options(fn () => Kelas::query()
                        ->with('programStudi')
                        ->get()
                        ->mapWithKeys(fn (Kelas $kelas): array => [$kelas->id => $kelas->getLabelWithProgramStudi()]))
                    ->required()
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Set $set): void {
                        $set('nama_kelas', Kelas::query()->whereKey($state)->value('nama_kelas'));
                    }),
                Forms\Components\TextInput::make('nama_kelas')
                    ->label('Nama Kelas')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('id_matkul')
                    ->label('Mata Kuliah')
                    ->options(fn () => MataKuliah::query()->pluck('nama_matkul', 'id'))
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('id_ruangan')
                    ->label('Ruangan')
                    ->options(fn () => Ruangan::query()->pluck('nama_ruangan', 'id'))
                    ->required()
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('nidn_dosen')
                    ->label('Dosen')
                    ->options(fn () => Dosen::query()->pluck('nama_dosen', 'nidn'))
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('hari')
                    ->options([
                        'Senin' => 'Senin',
                        'Selasa' => 'Selasa',
                        'Rabu' => 'Rabu',
                        'Kamis' => 'Kamis',
                        'Jumat' => 'Jumat',
                        'Sabtu' => 'Sabtu',
                        'Minggu' => 'Minggu',
                    ])
                    ->required(),
                Forms\Components\TimePicker::make('jam_mulai')
                    ->label('Jam Mulai')
                    ->seconds(false)
                    ->required(),
                Forms\Components\TimePicker::make('jam_selesai')
                    ->label('Jam Selesai')
                    ->seconds(false)
                    ->after('jam_mulai')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $panel = Filament::getCurrentPanel()?->getId();

        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->orderByRaw("CASE hari WHEN 'Senin' THEN 1 WHEN 'Selasa' THEN 2 WHEN 'Rabu' THEN 3 WHEN 'Kamis' THEN 4 WHEN 'Jumat' THEN 5 WHEN 'Sabtu' THEN 6 WHEN 'Minggu' THEN 7 ELSE 8 END")
                ->orderBy('jam_mulai'))
            ->heading(match ($panel) {
                'mahasiswa' => null,
                'dosen' => 'Jadwal Mengajar',
                default => null,
            })
            ->columns(match ($panel) {
                'mahasiswa' => [
                    Tables\Columns\TextColumn::make('hari')
                        ->label('Hari')
                        ->formatStateUsing(fn (?string $state): string => ucfirst((string) $state)),
                    Tables\Columns\TextColumn::make('jam_mulai')
                        ->label('Jam')
                        ->formatStateUsing(fn ($state, JadwalLab $record): string => substr((string) $state, 0, 5).' – '.substr((string) $record->jam_selesai, 0, 5)),
                    Tables\Columns\TextColumn::make('mataKuliah.nama_matkul')
                        ->label('Mata Kuliah')
                        ->placeholder('-'),
                    Tables\Columns\TextColumn::make('dosen.nama_dosen')
                        ->label('Dosen Pengampu')
                        ->placeholder('-'),
                    Tables\Columns\TextColumn::make('ruangan.nama_ruangan')
                        ->label('Ruangan')
                        ->icon('heroicon-o-map-pin')
                        ->placeholder('-'),
                ],
                'dosen' => [
                    Tables\Columns\TextColumn::make('hari')
                        ->label('Hari')
                        ->formatStateUsing(function (?string $state): string {
                            $day = ucfirst((string) $state);
                            $today = [
                                0 => 'minggu',
                                1 => 'senin',
                                2 => 'selasa',
                                3 => 'rabu',
                                4 => 'kamis',
                                5 => 'jumat',
                                6 => 'sabtu',
                            ][now()->dayOfWeek];

                            return e($day).(mb_strtolower((string) $state) === $today
                                ? ' <span style="margin-left: 6px; border-radius: 9999px; background: #fee2e2; color: #b91c1c; padding: 3px 8px; font-size: 11px;">Hari ini</span>'
                                : '');
                        })
                        ->html(),
                    Tables\Columns\TextColumn::make('mataKuliah.nama_matkul')
                        ->label('Mata Kuliah')
                        ->placeholder('-')
                        ->description(fn (JadwalLab $record): string => $record->nama_kelas),
                    Tables\Columns\TextColumn::make('ruangan.nama_ruangan')
                        ->label('Ruangan')
                        ->placeholder('-'),
                    Tables\Columns\TextColumn::make('jam_mulai')
                        ->label('Jam')
                        ->formatStateUsing(fn ($state, JadwalLab $record): string => substr((string) $state, 0, 5).'–'.substr((string) $record->jam_selesai, 0, 5)),
                ],
                default => [
                    Tables\Columns\TextColumn::make('hari')
                        ->label('Hari')
                        ->formatStateUsing(function (?string $state): string {
                            $day = ucfirst((string) $state);
                            $today = [
                                0 => 'minggu',
                                1 => 'senin',
                                2 => 'selasa',
                                3 => 'rabu',
                                4 => 'kamis',
                                5 => 'jumat',
                                6 => 'sabtu',
                            ][now()->dayOfWeek];

                            return e($day).(mb_strtolower((string) $state) === $today
                                ? ' <span style="margin-left: 6px; border-radius: 9999px; background: #fee2e2; color: #b91c1c; padding: 3px 8px; font-size: 11px;">Hari ini</span>'
                                : '');
                        })
                        ->html(),
                    Tables\Columns\TextColumn::make('mataKuliah.nama_matkul')
                        ->label('Mata Kuliah')
                        ->placeholder('-'),
                    Tables\Columns\TextColumn::make('jam_mulai')
                        ->label('Jam')
                        ->formatStateUsing(fn ($state, JadwalLab $record): string => substr((string) $state, 0, 5).'–'.substr((string) $record->jam_selesai, 0, 5)),
                    Tables\Columns\TextColumn::make('ruangan.nama_ruangan')
                        ->label('Ruangan')
                        ->placeholder('-'),
                    Tables\Columns\TextColumn::make('dosen.nama_dosen')
                        ->label('Nama Dosen')
                        ->placeholder('-'),
                ],
            })
            ->recordClasses(fn (JadwalLab $record): ?string => in_array($panel, ['mahasiswa', 'dosen'], true)
                && mb_strtolower((string) $record->hari) === [
                    0 => 'minggu',
                    1 => 'senin',
                    2 => 'selasa',
                    3 => 'rabu',
                    4 => 'kamis',
                    5 => 'jumat',
                    6 => 'sabtu',
                ][now()->dayOfWeek]
                ? 'bg-red-50 dark:bg-red-950/30'
                : null)
            ->filters([])
            ->actions($panel === 'admin' ? [
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Jadwal Lab'),
            ] : [])
            ->bulkActions($panel === 'admin' ? [
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Jadwal Lab'),
                ]),
            ] : []);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (Filament::getCurrentPanel()?->getId() === 'dosen') {
            $nidn = Filament::auth()->user()?->nidn;

            return $query->where('nidn_dosen', $nidn);
        }

        if (Filament::getCurrentPanel()?->getId() === 'mahasiswa') {
            $idKelas = Filament::auth()->user()?->id_kelas;

            return $idKelas === null
                ? $query->whereRaw('1 = 0')
                : $query->where('id_kelas', $idKelas);
        }

        return $query;
    }



    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public static function canViewAny(): bool
    {
        return true;
    }

    public static function canCreate(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }

    public static function canEdit($record): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }

    public static function canDelete($record): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }

    public static function canDeleteAny(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJadwalLabs::route('/'),
            'create' => Pages\CreateJadwalLab::route('/create'),
            'edit' => Pages\EditJadwalLab::route('/{record}/edit'),
        ];
    }
}
