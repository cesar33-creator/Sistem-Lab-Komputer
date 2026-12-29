<?php

namespace App\Filament\Resources\MahasiswaResource\Pages;

use App\Filament\Resources\MahasiswaResource;
use App\Models\Absensi;
use App\Models\Mahasiswa;
use App\Models\Pertemuan;
use App\Models\ProgramStudi;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\HtmlString;

class ListMahasiswas extends ListRecords
{
    protected static string $resource = MahasiswaResource::class;

    protected static string $view = 'filament.resources.mahasiswa-resource.pages.mahasiswas';

    public string $search = '';

    public ?string $prodiId = null;

    public ?string $angkatan = null;

    public string $sortBy = 'nama_asc';

    public int $perPage = 5;

    public int $halamanAktif = 1;

    public function getBreadcrumb(): ?string
    {
        return 'Mahasiswa';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-xs text-gray-500 dark:text-gray-400">Kelola Data Mahasiswa Praktikum</span>');
    }

    public function updatedSearch(): void
    {
        $this->halamanAktif = 1;
    }

    public function updatedProdiId(): void
    {
        $this->halamanAktif = 1;
    }

    public function updatedAngkatan(): void
    {
        $this->halamanAktif = 1;
    }

    public function updatedSortBy(): void
    {
        $this->halamanAktif = 1;
    }

    public function pindahHalaman(int $page): void
    {
        $lastPage = max(1, (int) $this->paginatedMahasiswa->lastPage());
        $this->halamanAktif = min($lastPage, max(1, $page));
    }

    public function halamanSebelumnya(): void
    {
        $this->halamanAktif = max(1, $this->halamanAktif - 1);
    }

    public function halamanBerikutnya(): void
    {
        $lastPage = max(1, (int) $this->paginatedMahasiswa->lastPage());
        $this->halamanAktif = min($lastPage, $this->halamanAktif + 1);
    }

    public function getTotalMahasiswaProperty(): int
    {
        return (clone static::getResource()::getEloquentQuery())->count();
    }

    /** @return Collection<int|string, string> id => nama_prodi */
    public function getProdiListProperty(): Collection
    {
        if (Schema::hasTable('program_studis')) {
            return ProgramStudi::query()
                ->orderBy('nama_prodi')
                ->pluck('nama_prodi', 'id');
        }

        return collect();
    }

    public function getAngkatanListProperty(): Collection
    {
        if (! Schema::hasColumn('mahasiswas', 'angkatan')) {
            return collect();
        }

        return Mahasiswa::query()
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '')
            ->distinct()
            ->orderByDesc('angkatan')
            ->pluck('angkatan');
    }

    public function getPaginatedMahasiswaProperty(): LengthAwarePaginator
    {
        /** @var Builder $query */
        $query = static::getResource()::getEloquentQuery();

        if (method_exists(Mahasiswa::class, 'programStudi')) {
            $query->with('programStudi');
        } elseif (method_exists(Mahasiswa::class, 'prodi')) {
            $query->with('prodi');
        }

        if (trim($this->search) !== '') {
            $keyword = trim($this->search);
            $query->where(function (Builder $q) use ($keyword) {
                $q->where('nim', 'like', "%{$keyword}%")
                    ->orWhere('nama_lengkap', 'like', "%{$keyword}%");
            });
        }

        if ($this->prodiId && Schema::hasColumn('mahasiswas', 'id_prodi')) {
            $query->where('id_prodi', $this->prodiId);
        }

        if ($this->angkatan && Schema::hasColumn('mahasiswas', 'angkatan')) {
            $query->where('angkatan', $this->angkatan);
        }

        match ($this->sortBy) {
            'nama_desc' => $query->orderByDesc('nama_lengkap'),
            'nim_asc'   => $query->orderBy('nim'),
            'nim_desc'  => $query->orderByDesc('nim'),
            default     => $query->orderBy('nama_lengkap'),
        };

        $paginator = $query->paginate($this->perPage, ['*'], 'custom_page', $this->halamanAktif);

        if ($this->halamanAktif > $paginator->lastPage() && $paginator->lastPage() >= 1) {
            $this->halamanAktif = $paginator->lastPage();
            $paginator = $query->paginate($this->perPage, ['*'], 'custom_page', $this->halamanAktif);
        }

        $items = $paginator->getCollection();

        if ($items->isEmpty()) {
            return $paginator;
        }

        $nims = $items->pluck('nim')->all();
        $totalPertemuan = Schema::hasTable('pertemuans')
            ? max(1, (int) Pertemuan::query()->count())
            : 10;

        $absensiByNim = Schema::hasTable('absensis')
            ? Absensi::query()
                ->whereIn('nim', $nims)
                ->get(['nim', 'status_kehadiran', 'progres'])
                ->groupBy('nim')
            : collect();

        $hasNilaiColumn = Schema::hasColumn('mahasiswas', 'nilai');

        $enriched = $items->map(function (Mahasiswa $mhs) use ($absensiByNim, $totalPertemuan, $hasNilaiColumn) {
            $records = $absensiByNim->get($mhs->nim, collect());
            $hadir = $records->where('status_kehadiran', 'Hadir')->count();

            $totalProgres = (float) $records->sum('progres');
            if ($totalProgres > 0) {
                $persenKehadiran = min(100, round($totalProgres, 1));
            } elseif ($records->isNotEmpty()) {
                $persenKehadiran = min(100, round(($hadir / $totalPertemuan) * 100, 1));
            } else {
                $persenKehadiran = 0.0;
            }

            $mhs->kehadiran_persen = $persenKehadiran;
            $mhs->nilai_tampil = $hasNilaiColumn && $mhs->nilai !== null && $mhs->nilai !== ''
                ? $mhs->nilai
                : '-';

            return $mhs;
        });

        $paginator->setCollection($enriched);

        return $paginator;
    }

    public function getEditUrl(Mahasiswa $record): string
    {
        $resourceClass = static::getResource();

        if (! $resourceClass::canEdit($record)) {
            return '#';
        }

        return $resourceClass::getUrl('edit', ['record' => $record]);
    }

    public function deleteMahasiswaAction(): Action
    {
        return Action::make('deleteMahasiswa')
            ->label('Delete')
            ->color('danger')
            ->icon('heroicon-o-trash')
            ->requiresConfirmation()
            ->modalHeading('Delete Student')
            ->modalDescription('Are you sure you want to delete this student?')
            ->modalSubmitActionLabel('Delete')
            ->modalCancelActionLabel('Cancel')
            ->action(function (array $arguments): void {
                $key = $arguments['key'] ?? null;

                if ((! is_string($key) && ! is_int($key)) || (string) $key === '') {
                    Notification::make()
                        ->title('Invalid student identifier')
                        ->danger()
                        ->send();

                    return;
                }

                $this->hapusRecord($key);
            });
    }

    protected function hapusRecord(int|string $key): void
    {
        $record = Mahasiswa::query()->find($key);

        if (! $record) {
            Notification::make()
                ->title('Student not found')
                ->danger()
                ->send();

            return;
        }

        if (! static::getResource()::canDelete($record)) {
            Notification::make()
                ->title('You are not authorized to delete this student')
                ->danger()
                ->send();

            return;
        }

        $record->delete();

        Notification::make()
            ->title('Student deleted successfully')
            ->success()
            ->send();
    }
}