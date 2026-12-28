<?php

namespace App\Filament;

use App\Models\Dosen;
use App\Models\ProgramStudi;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Pages\Auth\EditProfile;
use Filament\Support\Enums\Alignment;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class EditBiodataMahasiswa extends EditProfile
{
    protected static string $view = 'filament.mahasiswa.edit-biodata';

    public static function getLabel(): string
    {
        return 'Edit Biodata';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui data diri kamu. NIM tidak dapat diubah.</span>');
    }

    public function form(Form $form): Form
    {
        return $form->inlineLabel(false)->columns(['default' => 1, 'md' => 2])->schema([
            TextInput::make('nama_lengkap')->label('Nama Lengkap')->required()->maxLength(150),
            TextInput::make('nim')->label('NIM')->disabled()->dehydrated(false)
                ->helperText('NIM tidak dapat diubah'),
            Select::make('id_prodi')->label('Program Studi')
                ->options(fn () => ProgramStudi::query()->orderBy('nama_prodi')->pluck('nama_prodi', 'id'))
                ->searchable()->exists('program_studis', 'id')->required(),
            Select::make('angkatan')->label('Angkatan')
                ->options(fn (): array => array_combine(range(2155, 1901), range(2155, 1901)))
                ->searchable()->required()->rules(['integer', 'between:1901,2155']),
            Select::make('semester')->label('Semester')
                ->options(array_combine(range(1, 8), range(1, 8)))
                ->required()->rules(['integer', 'between:1,8']),
            Select::make('nidn_wali')->label('Dosen Wali')
                ->options(fn () => Dosen::query()->orderBy('nama_dosen')->pluck('nama_dosen', 'nidn'))
                ->searchable()->exists('dosens', 'nidn'),
        ]);
    }

    protected function getFormActions(): array
    {
        return [$this->getCancelFormAction(), $this->getSaveFormAction()];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->label('Simpan Perubahan');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->label('Batal');
    }

    public function getFormActionsAlignment(): string|Alignment
    {
        return Alignment::End;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Biodata berhasil diperbarui';
    }
}
