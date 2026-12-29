<?php

namespace App\Filament\Resources\KelasResource\Pages;

use App\Filament\Resources\KelasResource;
use App\Models\Kelas;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class EditKelas extends EditRecord
{
    protected static string $resource = KelasResource::class;

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return DB::transaction(function () use ($record, $data): Model {
            $oldName = $record->nama_kelas;
            $record->update($data);

            if ($record->nama_kelas !== $oldName) {
                $record->jadwalLabs()
                    ->where('nama_kelas', $oldName)
                    ->update(['nama_kelas' => $record->nama_kelas]);
            }

            return $record;
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (Kelas $record, Actions\DeleteAction $action): void {
                    if (! KelasResource::canRemoveClass($record)) {
                        KelasResource::notifyClassInUse();
                        $action->halt();
                    }
                })
                ->label('Delete Kelas')
        ];
    }
}
