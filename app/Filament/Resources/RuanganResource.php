<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RuanganResource\Pages;
use App\Models\Ruangan;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RuanganResource extends Resource
{
    protected static ?string $model = Ruangan::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';

    protected static ?string $navigationLabel = 'Ruangan';

    protected static ?string $navigationGroup = 'Laboratorium';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_ruangan')
                    ->label('Nama Ruangan')
                    ->maxLength(255)
                    ->required(),
                Forms\Components\TextInput::make('kapasitas')
                    ->label('Kapasitas')
                    ->integer()
                    ->minValue(0)
                    ->maxValue(2147483647)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->locale('id')->isoFormat('dddd');
        $currentTime = $now->format('H:i:s');

        return $table
            ->modifyQueryUsing(fn(Builder $query) => $query->with([
                'jadwalLabs' => fn($scheduleQuery) => $scheduleQuery
                    ->where('hari', $today)
                    ->with('mataKuliah')
                    ->orderBy('jam_mulai'),
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('nama_ruangan')
                    ->label('Ruangan')
                    ->searchable()
                    ->description(function (Ruangan $record) use ($currentTime): string {
                        $schedule = $record->jadwalLabs->first(
                            fn($item) => $currentTime >= $item->jam_mulai && $currentTime <= $item->jam_selesai
                        ) ?? $record->jadwalLabs->first(
                            fn($item) => $currentTime < $item->jam_mulai
                        );

                        if (! $schedule) {
                            return 'Tidak ada sesi lagi hari ini';
                        }

                        $subject = $schedule->mataKuliah->nama_matkul ?? '-';
                        $className = $schedule->nama_kelas;

                        if ($currentTime >= $schedule->jam_mulai && $currentTime <= $schedule->jam_selesai) {
                            return $subject . ' · ' . $className . ', sampai ' . Carbon::parse($schedule->jam_selesai)->format('H:i');
                        }

                        return 'Berikutnya: ' . $subject . ' · ' . $className . ', pukul ' . Carbon::parse($schedule->jam_mulai)->format('H:i');
                    }),
                Tables\Columns\TextColumn::make('status_ruangan')
                    ->label('Status')
                    ->state(function (Ruangan $record) use ($currentTime): string {
                        $isOccupied = $record->jadwalLabs->contains(
                            fn($item) => $currentTime >= $item->jam_mulai && $currentTime <= $item->jam_selesai
                        );

                        return $isOccupied ? 'Terpakai' : 'Kosong';
                    })
                    ->badge()
                    ->color(fn(string $state): string => $state === 'Terpakai' ? 'danger' : 'success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status_ruangan')
                    ->label('Status')
                    ->options([
                        'terpakai' => 'Terpakai',
                        'kosong' => 'Kosong',
                    ])
                    ->query(function (Builder $query, array $data) use ($today, $currentTime): Builder {
                        if ($data['value'] === 'terpakai') {
                            return $query->whereHas('jadwalLabs', fn($scheduleQuery) => $scheduleQuery
                                ->where('hari', $today)
                                ->where('jam_mulai', '<=', $currentTime)
                                ->where('jam_selesai', '>=', $currentTime));
                        }

                        if ($data['value'] === 'kosong') {
                            return $query->whereDoesntHave('jadwalLabs', fn($scheduleQuery) => $scheduleQuery
                                ->where('hari', $today)
                                ->where('jam_mulai', '<=', $currentTime)
                                ->where('jam_selesai', '>=', $currentTime));
                        }

                        return $query;
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Ruangan'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->modalHeading('Delete Ruangan'),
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
            'index' => Pages\ListRuangans::route('/'),
            'create' => Pages\CreateRuangan::route('/create'),
            'edit' => Pages\EditRuangan::route('/{record}/edit'),
        ];
    }
}
