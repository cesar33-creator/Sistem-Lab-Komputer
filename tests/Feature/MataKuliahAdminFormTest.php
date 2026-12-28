<?php

namespace Tests\Feature;

use App\Filament\Resources\MataKuliahResource\Pages\CreateMataKuliah;
use App\Filament\Resources\MataKuliahResource\Pages\EditMataKuliah;
use App\Models\MataKuliah;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MataKuliahAdminFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('mata_kuliahs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_matkul');
            $table->timestamps();
        });

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
    }

    public function test_admin_can_create_and_edit_mata_kuliah(): void
    {
        Livewire::test(CreateMataKuliah::class)
            ->fillForm(['nama_matkul' => 'Pemrograman Web'])
            ->call('create')
            ->assertHasNoFormErrors();

        $mataKuliah = MataKuliah::query()->sole();
        $this->assertSame('Pemrograman Web', $mataKuliah->nama_matkul);

        Livewire::test(EditMataKuliah::class, ['record' => $mataKuliah->getKey()])
            ->assertFormSet(['nama_matkul' => 'Pemrograman Web'])
            ->fillForm(['nama_matkul' => 'Basis Data'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mata_kuliahs', ['id' => $mataKuliah->getKey(), 'nama_matkul' => 'Basis Data']);
    }

    public function test_nama_mata_kuliah_is_required_and_limited_to_255_characters(): void
    {
        Livewire::test(CreateMataKuliah::class)
            ->fillForm(['nama_matkul' => ''])
            ->call('create')
            ->assertHasFormErrors(['nama_matkul']);

        Livewire::test(CreateMataKuliah::class)
            ->fillForm(['nama_matkul' => str_repeat('a', 256)])
            ->call('create')
            ->assertHasFormErrors(['nama_matkul']);

        $this->assertDatabaseCount('mata_kuliahs', 0);
    }
}
