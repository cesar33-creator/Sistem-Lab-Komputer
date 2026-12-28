<?php

namespace App\Filament;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Pages\Auth\EditProfile;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

abstract class EditBiodata extends EditProfile
{
    abstract protected function photoDirectory(): string;

    public static function getLabel(): string
    {
        return 'Edit Biodata';
    }

    protected function photoUpload(): FileUpload
    {
        return FileUpload::make('foto')
            ->label('Ganti Foto')
            ->disk('local')
            ->directory(fn () => $this->photoDirectory())
            ->visibility('private')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(2048)
            ->previewable(false)
            ->getUploadedFileUsing(function (string $file): ?array {
                if (! $this->validPhotoPath($file) || ! Storage::disk('local')->exists($file)) {
                    return null;
                }

                return [
                    'name' => basename($file),
                    'size' => Storage::disk('local')->size($file),
                    'type' => Storage::disk('local')->mimeType($file),
                    'url' => null,
                ];
            })
            ->helperText('Opsional. JPG, PNG, atau WEBP, maksimal 2 MB.');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $photo = $data['foto'] ?? null;
        if ($photo !== null && (! is_string($photo) || ! $this->validPhotoPath($photo) || ! Storage::disk('local')->exists($photo))) {
            throw ValidationException::withMessages(['data.foto' => 'File foto tidak valid atau tidak ditemukan.']);
        }

        return $data;
    }

    private function validPhotoPath(string $file): bool
    {
        return $file === $this->photoDirectory().'/'.basename($file)
            && ! str_contains($file, '\\')
            && ! in_array(basename($file), ['.', '..'], true);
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
