<?php

namespace App\Filament\Resources\KelasResource\Pages;

use App\Filament\Resources\KelasResource;
use App\Models\JadwalLab;
use Filament\Actions;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class ListKelas extends ListRecords
{
    protected static string $resource = KelasResource::class;

    public function getView(): string
    {
        return $this->isDosenPanel()
            ? 'filament.resources.kelas-resource.pages.kelas-dosen'
            : parent::getView();
    }

    public function getTitle(): string
    {
        return $this->isDosenPanel() ? 'Kelas Saya' : parent::getTitle();
    }

    public function getSubheading(): string|Htmlable|null
    {
        return $this->isDosenPanel()
            ? new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Daftar kelas praktikum yang diampu</span>')
            : null;
    }

    public function getTeachingSchedulesProperty(): Collection
    {
        $nidn = Auth::guard('dosen')->id();

        abort_unless($this->isDosenPanel() && $nidn, 403);

        return JadwalLab::query()
            ->where('nidn_dosen', $nidn)
            ->with(['mataKuliah', 'ruangan', 'kelas' => fn ($query) => $query->withCount('mahasiswas'), 'kelas.programStudi'])
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->get();
    }

    protected function isDosenPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'dosen';
    }

    protected function getHeaderActions(): array
    {
        if ($this->isDosenPanel()) {
            return [];
        }

        return [
            Actions\CreateAction::make(),
        ];
    }
}
