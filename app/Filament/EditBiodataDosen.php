<?php

namespace App\Filament;

use App\Models\ProgramStudi;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Actions\Action;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class EditBiodataDosen extends EditBiodata
{

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label(__('filament-panels::pages/auth/edit-profile.form.actions.save.label'));
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label(__('filament-panels::pages/auth/edit-profile.actions.cancel.label'));
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui data diri sebagai dosen pengampu</span>');
    }

    public function form(Form $form): Form
    {
        return $form->inlineLabel(false)->schema([
            Grid::make(['default' => 1, 'lg' => 3])->schema([
                Section::make()
                    ->columnSpan(['default' => 1, 'lg' => 1])
                    ->schema([
                        Placeholder::make('profil')
                            ->hiddenLabel()
                            ->content(fn () => view('filament.dosen.profile-card', ['dosen' => $this->getUser()->load('programStudi')])),
                        $this->photoUpload(),
                    ]),
                Section::make('Data Diri')
                    ->columnSpan(['default' => 1, 'lg' => 2])
                    ->schema([
                        TextInput::make('nama_dosen')->label('Nama Lengkap')->required()->maxLength(255),
                        TextInput::make('nidn')->label('NIDN')->disabled()->dehydrated(false)
                            ->helperText('NIDN tidak dapat diubah karena digunakan sebagai identitas akun.'),
                        Select::make('id_prodi')->label('Program Studi')
                            ->options(fn () => ProgramStudi::query()->orderBy('nama_prodi')->pluck('nama_prodi', 'id'))
                            ->exists('program_studis', 'id')->searchable()->required(),
                    ]),
            ]),
        ]);
    }

    protected function photoDirectory(): string
    {
        return 'foto-dosen/'.bin2hex((string) $this->getUser()->getAuthIdentifier());
    }
}
