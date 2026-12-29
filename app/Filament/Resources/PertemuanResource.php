<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PertemuanResource\Pages;
use App\Models\JadwalLab;
use App\Models\Pertemuan;
use App\Support\JadwalAbsensi;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PertemuanResource extends Resource
{
    protected static ?string $model = Pertemuan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Pertemuan';

    protected static ?string $navigationGroup = 'Perkuliahan';

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'dosen' && auth('dosen')->check();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canView(Model $record): bool
    {
        return static::ownsRecord($record);
    }

    public static function canEdit(Model $record): bool
    {
        return static::ownsRecord($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::ownsRecord($record);
    }

    public static function canDeleteAny(): bool
    {
        return static::canViewAny();
    }

    protected static function ownsRecord(Model $record): bool
    {
        return static::canViewAny() && JadwalAbsensi::query()->whereKey($record->id_jadwal)->exists();
    }

    public static function getEloquentQuery(): Builder
    {
        if (! static::canViewAny()) {
            return parent::getEloquentQuery()->whereRaw('1 = 0');
        }

        return parent::getEloquentQuery()
            ->whereHas('jadwalLab', fn (Builder $query) => $query->where('nidn_dosen', auth('dosen')->id()));
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('id_jadwal')
                    ->label('Jadwal Lab')
                    ->options(fn() => JadwalAbsensi::query()
                        ->with(['mataKuliah', 'ruangan'])
                        ->orderBy('hari')
                        ->orderBy('jam_mulai')
                        ->get()
                        ->mapWithKeys(fn(JadwalLab $jadwal) => [
                            $jadwal->id => sprintf(
                                '%s · %s · %s · %s–%s',
                                $jadwal->mataKuliah->nama_matkul ?? 'Mata kuliah tidak diketahui',
                                $jadwal->hari,
                                $jadwal->nama_kelas,
                                substr((string) $jadwal->jam_mulai, 0, 5),
                                substr((string) $jadwal->jam_selesai, 0, 5),
                            ),
                        ]))
                    ->searchable()
                    ->preload()
                    ->in(fn () => JadwalAbsensi::query()->pluck('id')->all())
                    ->disabledOn('edit')
                    ->helperText('Jadwal tidak dapat diubah setelah pertemuan dibuat agar data absensi tetap terhubung.')
                    ->required(),
                Forms\Components\TextInput::make('pertemuan_ke')
                    ->label('Pertemuan Ke')
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                Forms\Components\DatePicker::make('tanggal')
                    ->label('Tanggal Pertemuan')
                    ->native(false)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('pertemuan_ke')
                    ->label('Pertemuan')
                    ->formatStateUsing(fn($state): string => 'Pertemuan ' . $state)
                    ->sortable(),
                Tables\Columns\TextColumn::make('jadwalLab.mataKuliah.nama_matkul')
                    ->label('Mata Kuliah')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('jadwalLab.hari')
                    ->label('Hari')
                    ->formatStateUsing(fn(?string $state): string => ucfirst((string) $state))
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('jadwalLab.nama_kelas')
                    ->label('Kelas')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('jadwalLab.ruangan.nama_ruangan')
                    ->label('Ruangan')
                    ->placeholder('-'),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Pertemuan')
                    ->modalDescription('Deleting this meeting will also delete all associated student attendance records.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Pertemuan')
                        ->modalDescription('Deleting the selected meetings will also delete all associated student attendance records.'),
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
            'index' => Pages\ListPertemuans::route('/'),
            'create' => Pages\CreatePertemuan::route('/create'),
            'edit' => Pages\EditPertemuan::route('/{record}/edit'),
        ];
    }
}
