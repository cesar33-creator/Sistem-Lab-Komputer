<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KelasResource\Pages;
use App\Models\Kelas;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class KelasResource extends Resource
{
    protected static ?string $model = Kelas::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'Kelas';

    protected static ?string $navigationGroup = 'Perkuliahan';

    protected static ?string $modelLabel = 'Kelas';

    protected static ?string $pluralModelLabel = 'Kelas';

    public static function getNavigationLabel(): string
    {
        return Filament::getCurrentPanel()?->getId() === 'dosen' ? 'Kelas Saya' : 'Kelas';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_kelas')
                    ->label('Nama Kelas')
                    ->placeholder('Contoh: Reguler A')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('id_prodi')
                    ->label('Program Studi')
                    ->relationship('programStudi', 'nama_prodi')
                    ->searchable()
                    ->preload()
                    ->exists('program_studis', 'id')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_kelas')
                    ->label('Nama Kelas')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('programStudi.nama_prodi')
                    ->label('Program Studi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('mahasiswas_count')
                    ->counts('mahasiswas')
                    ->label('Jumlah Mahasiswa')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Kelas')
                    ->before(function (Kelas $record, Tables\Actions\DeleteAction $action): void {
                        if (! static::canRemoveClass($record)) {
                            static::notifyClassInUse();
                            $action->halt();
                        }
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canViewAny(): bool
    {
        return in_array(Filament::getCurrentPanel()?->getId(), ['admin', 'dosen'], true);
    }

    public static function canCreate(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin' && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin' && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin' && parent::canDelete($record);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canRemoveClass(Kelas $record): bool
    {
        foreach (['mahasiswas', 'jadwal_labs', 'nilais', 'moduls', 'tugas'] as $table) {
            if (DB::table($table)->where('id_kelas', $record->getKey())->exists()) {
                return false;
            }
        }

        return true;
    }

    public static function notifyClassInUse(): void
    {
        Notification::make()
            ->title('Kelas tidak dapat dihapus')
            ->body('Kelas masih digunakan oleh mahasiswa, jadwal, nilai, modul, atau tugas.')
            ->danger()
            ->send();
    }

    public static function canGloballySearch(): bool
    {
        // Filament checks searchable resources before rendering the custom provider's search field.
        return Filament::getCurrentPanel()?->getId() === 'dosen'
            ? auth('dosen')->check()
            : parent::canGloballySearch();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKelas::route('/'),
            'create' => Pages\CreateKelas::route('/create'),
            'edit' => Pages\EditKelas::route('/{record}/edit'),
        ];
    }
}
