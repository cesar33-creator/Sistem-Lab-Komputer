<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ModulResource\Pages;
use App\Models\JadwalLab;
use App\Models\Modul;
use App\Support\JadwalAbsensi;
use App\Support\TeachingScheduleLabel;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ModulResource extends Resource
{
    protected static ?string $model = Modul::class;

    protected static ?string $navigationIcon = 'heroicon-o-folder';

    protected static ?string $navigationLabel = 'Modul';

    public static function getNavigationLabel(): string
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa' ? 'Modul Praktikum' : parent::getNavigationLabel();
    }

    public static function getNavigationGroup(): ?string
    {
        return Filament::getCurrentPanel()?->getId() === 'mahasiswa' ? 'Praktikum' : 'Perkuliahan';
    }

    public static function canViewAny(): bool
    {
        return match (Filament::getCurrentPanel()?->getId()) {
            'dosen' => Auth::guard('dosen')->check(),
            'mahasiswa' => Auth::guard('mahasiswa')->check(),
            default => false,
        };
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'dosen' && Auth::guard('dosen')->check();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canCreate() && $record->nidn_dosen === Auth::guard('dosen')->id();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canEdit($record);
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        return match (Filament::getCurrentPanel()?->getId()) {
            'dosen' => Auth::guard('dosen')->check()
                ? $query->where('nidn_dosen', Auth::guard('dosen')->id())->whereNotNull('id_kelas')
                : $query->whereRaw('1 = 0'),
            'mahasiswa' => Auth::guard('mahasiswa')->user()?->id_kelas
                ? $query->where('id_kelas', Auth::guard('mahasiswa')->user()->id_kelas)->whereNotNull('nidn_dosen')
                : $query->whereRaw('1 = 0'),
            default => $query->whereRaw('1 = 0'),
        };
    }

    public static function uploadDirectory(): string
    {
        abort_unless(static::canCreate(), 403);

        return 'modul/'.bin2hex((string) Auth::guard('dosen')->id());
    }

    public static function validFilePath(string $path): bool
    {
        return $path === static::uploadDirectory().'/'.basename($path)
            && ! str_contains($path, '\\')
            && basename($path) !== '.'
            && basename($path) !== '..';
    }

    public static function validateFilePath(array $data): void
    {
        $path = $data['file_modul'] ?? null;
        if ($path && (! static::validFilePath($path) || ! Storage::disk('local')->exists($path))) {
            throw ValidationException::withMessages(['data.file_modul' => 'File modul tidak valid atau tidak ditemukan.']);
        }
    }

    public static function scheduleOptions(?Modul $record = null): array
    {
        $options = JadwalAbsensi::query()->with(['kelas', 'mataKuliah'])->get()
            ->mapWithKeys(fn (JadwalLab $schedule): array => [
                "{$schedule->id_kelas}:{$schedule->id_matkul}" => ($schedule->kelas?->nama_kelas ?? $schedule->nama_kelas).' - '.($schedule->mataKuliah?->nama_matkul ?? 'Mata kuliah tidak diketahui'),
            ])->all();

        if ($record && $record->id_kelas) {
            $key = $record->id_matkul ? "{$record->id_kelas}:{$record->id_matkul}" : 'legacy';
            $options[$key] ??= ($record->kelas?->nama_kelas ?? 'Kelas tidak diketahui').' - '.($record->mataKuliah?->nama_matkul ?? 'Mata kuliah belum ditentukan');
        }

        return $options;
    }

    public static function assignSchedule(array $data, ?Modul $record = null): array
    {
        $selection = $data['kelas_mata_kuliah'] ?? '';
        unset($data['kelas_mata_kuliah']);

        if ($selection === 'legacy' && $record && $record->id_kelas && ! $record->id_matkul) {
            return $data;
        }

        if (! is_string($selection) || ! preg_match('/^(\d+):(\d+)$/', $selection, $matches)) {
            throw ValidationException::withMessages(['data.kelas_mata_kuliah' => 'Pilih kelas dan mata kuliah yang valid.']);
        }

        $kelas = (int) $matches[1];
        $matkul = (int) $matches[2];
        $unchanged = $record && (int) $record->id_kelas === $kelas && (int) $record->id_matkul === $matkul;
        if (! $unchanged && ! JadwalAbsensi::query()->where('id_kelas', $kelas)->where('id_matkul', $matkul)->exists()) {
            throw ValidationException::withMessages(['data.kelas_mata_kuliah' => 'Kelas dan mata kuliah tidak termasuk jadwal Anda.']);
        }

        $data['id_kelas'] = $kelas;
        $data['id_matkul'] = $matkul;

        return $data;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Informasi Modul')
                ->description('Tentukan identitas modul dan kelas yang akan menerimanya.')
                ->icon('heroicon-o-academic-cap')
                ->iconColor('primary')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Forms\Components\TextInput::make('nama_modul')
                        ->label('Nama Modul')
                        ->placeholder('Contoh: Modul 1 - Pengenalan Basis Data')
                        ->prefixIcon('heroicon-o-book-open')
                        ->required()->maxLength(255)
                        ->columnSpanFull(),
                    Forms\Components\Select::make('kelas_mata_kuliah')
                        ->label('Kelas - Mata Kuliah')
                        ->placeholder('Pilih kelas dan mata kuliah')
                        ->options(fn (?Modul $record) => static::scheduleOptions($record))
                        ->in(fn (?Modul $record) => array_keys(static::scheduleOptions($record)))
                        ->searchable()->required(),
                    Forms\Components\DatePicker::make('tanggal')
                        ->label('Tanggal')
                        ->default(now())->required(),
                ]),
            Forms\Components\Section::make('Materi dan Pengumuman')
                ->description('Tambahkan informasi dan file yang dapat diakses mahasiswa di kelas tujuan.')
                ->icon('heroicon-o-document-text')
                ->iconColor('primary')
                ->schema([
                    Forms\Components\Textarea::make('isi_pengumuman')
                        ->label('Isi Pengumuman')
                        ->placeholder('Tuliskan petunjuk atau informasi untuk mahasiswa...')
                        ->rows(4),
                    Forms\Components\FileUpload::make('file_modul')
                        ->label('File Modul')
                        ->disk('local')->directory(fn () => static::uploadDirectory())
                        ->visibility('private')->previewable(false)
                        ->getUploadedFileUsing(function (string $file): ?array {
                            if (! static::validFilePath($file) || ! Storage::disk('local')->exists($file)) {
                                return null;
                            }

                            return ['name' => basename($file), 'size' => Storage::disk('local')->size($file), 'type' => Storage::disk('local')->mimeType($file), 'url' => null];
                        })
                        ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                        ->maxSize(10240)
                        ->helperText('Opsional. PDF, DOC, atau DOCX, maksimal 10 MB.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('tanggal', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->when(
                in_array(Filament::getCurrentPanel()?->getId(), ['dosen', 'mahasiswa'], true),
                fn (Builder $query) => $query->with([
                    'kelas.programStudi',
                    'kelas.jadwalLabs' => fn ($schedules) => $schedules->when(
                        Filament::getCurrentPanel()?->getId() === 'dosen',
                        fn ($schedules) => $schedules->where('nidn_dosen', Auth::guard('dosen')->id()),
                    ),
                ]),
            ))
            ->contentGrid(['default' => 1, 'md' => 2, 'xl' => 3])
            ->searchPlaceholder('Cari nama modul')
            ->emptyStateHeading('Belum ada modul')
            ->emptyStateDescription(fn (): string => static::canCreate()
                ? 'Tambahkan modul untuk membagikan materi kepada mahasiswa.'
                : 'Modul untuk kelas Anda akan muncul di sini.')
            ->emptyStateIcon('heroicon-o-book-open')
            ->columns([
                Tables\Columns\Layout\Stack::make([
                    Tables\Columns\TextColumn::make('nama_modul')
                        ->label('Nama Modul')->searchable()->weight('bold')->size('lg')
                        ->icon('heroicon-o-book-open')->iconColor('primary')->wrap(),
                    Tables\Columns\TextColumn::make('mataKuliah.nama_matkul')
                        ->label('Mata Kuliah')->placeholder('Mata kuliah belum ditentukan')
                        ->icon('heroicon-o-academic-cap')->color('primary')->weight('medium')->wrap(),
                    Tables\Columns\TextColumn::make('kelas.nama_kelas')
                        ->label('Kelas')->icon('heroicon-o-user-group')->color('gray')
                        ->getStateUsing(fn (Modul $record): string => TeachingScheduleLabel::forClass(
                            $record->kelas,
                            $record->kelas?->jadwalLabs->where('nidn_dosen', $record->nidn_dosen)->where('id_matkul', $record->id_matkul) ?? collect(),
                        ))
                        ->wrap(),
                    Tables\Columns\TextColumn::make('dosen.nama_dosen')
                        ->label('Dosen')->icon('heroicon-o-user')->color('gray'),
                    Tables\Columns\TextColumn::make('tanggal')
                        ->label('Tanggal')->date('d M Y')->sortable()->icon('heroicon-o-calendar-days')->color('gray'),
                    Tables\Columns\TextColumn::make('isi_pengumuman')
                        ->label('Isi Pengumuman')->placeholder('Belum ada pengumuman.')
                        ->icon('heroicon-o-chat-bubble-left-right')->color('gray')->wrap(),
                    Tables\Columns\TextColumn::make('file_modul')
                        ->label('File')->formatStateUsing(fn (?string $state): string => filled($state) ? 'File tersedia' : 'Tanpa file')
                        ->placeholder('Tanpa file')->badge()
                        ->color(fn (?string $state): string => filled($state) ? 'success' : 'gray'),
                ])->space(3),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->label('Unduh')->icon('heroicon-o-arrow-down-tray')
                    ->visible(fn (Modul $record): bool => filled($record->file_modul))
                    ->action(function (Modul $record) {
                        abort_unless(static::getEloquentQuery()->whereKey($record->getKey())->exists(), 404);
                        if (! $record->file_modul || ! Storage::disk('local')->exists($record->file_modul)) {
                            Notification::make()->title('File modul tidak ditemukan')->danger()->send();

                            return null;
                        }

                        return Storage::disk('local')->download($record->file_modul);
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->modalHeading('Delete Modul'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListModuls::route('/'),
            'create' => Pages\CreateModul::route('/create'),
            'edit' => Pages\EditModul::route('/{record}/edit'),
        ];
    }
}
