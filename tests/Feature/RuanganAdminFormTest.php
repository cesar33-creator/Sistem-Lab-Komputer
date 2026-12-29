<?php

namespace Tests\Feature;

use App\Filament\Resources\RuanganResource\Pages\CreateRuangan;
use App\Filament\Resources\RuanganResource\Pages\EditRuangan;
use App\Models\Ruangan;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Tests\TestCase;

class RuanganAdminFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $migration = require database_path('migrations/2026_11_19_070809_create_ruangans_table.php');
        $migration->up();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
    }

    public function test_admin_can_create_and_edit_ruangan(): void
    {
        Livewire::test(CreateRuangan::class)
            ->assertDontSee('Status Ruangan')
            ->fillForm(['nama_ruangan' => 'Lab Komputer 1', 'kapasitas' => 30])
            ->call('create')
            ->assertHasNoFormErrors();

        $ruangan = Ruangan::query()->sole();
        $this->assertDatabaseHas('ruangans', [
            'id' => $ruangan->getKey(),
            'nama_ruangan' => 'Lab Komputer 1',
            'kapasitas' => 30,
        ]);

        Livewire::test(EditRuangan::class, ['record' => $ruangan->getKey()])
            ->assertFormSet(['nama_ruangan' => 'Lab Komputer 1', 'kapasitas' => 30])
            ->fillForm(['nama_ruangan' => 'Lab Komputer 2', 'kapasitas' => 40])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('ruangans', [
            'id' => $ruangan->getKey(),
            'nama_ruangan' => 'Lab Komputer 2',
            'kapasitas' => 40,
        ]);
    }

    public function test_ruangan_fields_are_validated_against_the_database_schema(): void
    {
        Livewire::test(CreateRuangan::class)
            ->fillForm(['nama_ruangan' => '', 'kapasitas' => null])
            ->call('create')
            ->assertHasFormErrors(['nama_ruangan' => 'required', 'kapasitas' => 'required']);

        Livewire::test(CreateRuangan::class)
            ->fillForm(['nama_ruangan' => str_repeat('a', 256), 'kapasitas' => -1])
            ->call('create')
            ->assertHasFormErrors(['nama_ruangan' => 'max', 'kapasitas' => 'min']);

        foreach (['1.5', '2147483648'] as $kapasitas) {
            Livewire::test(CreateRuangan::class)
                ->fillForm(['nama_ruangan' => 'Lab', 'kapasitas' => $kapasitas])
                ->call('create')
                ->assertHasFormErrors(['kapasitas']);
        }

        $this->assertDatabaseCount('ruangans', 0);
    }
}
