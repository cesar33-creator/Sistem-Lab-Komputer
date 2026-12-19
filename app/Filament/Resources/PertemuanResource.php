<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PertemuanResource\Pages;
use App\Models\JadwalLab;
use App\Models\Pertemuan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PertemuanResource extends Resource
{
    protected static ?string $model = Pertemuan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = 'Pertemuan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('id_jadwal')
                    ->label('Jadwal Lab')
                    ->options(fn() => JadwalLab::query()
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
                Tables\Actions\DeleteAction::make(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPertemuans::route('/'),
            'create' => Pages\CreatePertemuan::route('/create'),
            'edit' => Pages\EditPertemuan::route('/{record}/edit'),
        ];
    }
}
