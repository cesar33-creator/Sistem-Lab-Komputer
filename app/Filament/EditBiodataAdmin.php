<?php

namespace App\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rule;

class EditBiodataAdmin extends EditBiodata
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
        return new HtmlString('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui data diri administrator</span>');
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
                            ->content(fn () => view('filament.admin.profile-card', ['admin' => $this->getUser()])),
                        $this->photoUpload(),
                    ]),
                Section::make('Data Diri')
                    ->columnSpan(['default' => 1, 'lg' => 2])
                    ->schema([
                        TextInput::make('name')->label('Nama Lengkap')->required()->maxLength(255),
                        TextInput::make('email')->label('Email')->email()->required()->maxLength(255)
                            ->rule(fn () => Rule::unique('users', 'email')->ignore($this->getUser()->getAuthIdentifier()))
                            ->helperText('Email digunakan untuk masuk ke panel admin.'),
                    ]),
            ]),
        ]);
    }

    protected function photoDirectory(): string
    {
        return 'foto-admin/'.bin2hex((string) $this->getUser()->getAuthIdentifier());
    }
}
