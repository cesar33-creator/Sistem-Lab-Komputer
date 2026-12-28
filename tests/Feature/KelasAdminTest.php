<?php

namespace Tests\Feature;

use App\Filament\Resources\KelasResource;
use App\Filament\Resources\KelasResource\Pages\CreateKelas;
use App\Filament\Resources\KelasResource\Pages\EditKelas;
use App\Filament\Resources\KelasResource\Pages\ListKelas;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class KelasAdminTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_kelas');
            $table->foreignId('id_prodi')->constrained('program_studis');
            $table->timestamps();
        });
        foreach (['mahasiswas', 'jadwal_labs', 'nilais', 'moduls', 'tugas'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name): void {
                $table->id();
                $table->foreignId('id_kelas')->nullable()->constrained('kelas')->restrictOnDelete();
                if ($name === 'jadwal_labs') {
                    $table->string('nama_kelas')->nullable();
                    $table->timestamps();
                }
            });
        }
        DB::table('program_studis')->insert([
            ['id' => 1, 'nama_prodi' => 'Informatika'],
            ['id' => 2, 'nama_prodi' => 'Sistem Informasi'],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
    }

    public function test_admin_can_create_list_edit_and_delete_unused_class(): void
    {
        $this->assertTrue(KelasResource::shouldRegisterNavigation());
        Livewire::test(CreateKelas::class)
            ->fillForm(['nama_kelas' => 'Reguler A', 'id_prodi' => 1])
            ->call('create')->assertHasNoFormErrors();
        $kelas = Kelas::query()->sole();

        Livewire::test(ListKelas::class)
            ->assertCanSeeTableRecords([$kelas])
            ->assertSee('Reguler A')->assertSee('Informatika');

        Livewire::test(EditKelas::class, ['record' => $kelas->id])
            ->assertFormSet(['nama_kelas' => 'Reguler A', 'id_prodi' => 1])
            ->fillForm(['nama_kelas' => 'Reguler B', 'id_prodi' => 2])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('kelas', ['id' => $kelas->id, 'nama_kelas' => 'Reguler B', 'id_prodi' => 2]);

        Livewire::test(ListKelas::class)->callTableAction('delete', $kelas);
        $this->assertDatabaseMissing('kelas', ['id' => $kelas->id]);
    }

    public function test_class_fields_are_validated(): void
    {
        Livewire::test(CreateKelas::class)->fillForm(['nama_kelas' => '', 'id_prodi' => null])
            ->call('create')->assertHasFormErrors(['nama_kelas', 'id_prodi']);
        Livewire::test(CreateKelas::class)->fillForm(['nama_kelas' => str_repeat('a', 256), 'id_prodi' => 99])
            ->call('create')->assertHasFormErrors(['nama_kelas', 'id_prodi']);
        $this->assertDatabaseCount('kelas', 0);
    }

    public function test_renaming_class_updates_matching_schedule_names_but_preserves_custom_names(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'Reguler A', 'id_prodi' => 1]);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => $kelas->id, 'nama_kelas' => 'Reguler A'],
            ['id_kelas' => $kelas->id, 'nama_kelas' => 'Kelas Gabungan'],
        ]);

        Livewire::test(EditKelas::class, ['record' => $kelas->id])
            ->fillForm(['nama_kelas' => 'Reguler B'])
            ->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('jadwal_labs', ['id_kelas' => $kelas->id, 'nama_kelas' => 'Reguler B']);
        $this->assertDatabaseHas('jadwal_labs', ['id_kelas' => $kelas->id, 'nama_kelas' => 'Kelas Gabungan']);
    }

    public function test_linked_class_cannot_be_deleted_from_list_or_edit(): void
    {
        foreach (['mahasiswas', 'jadwal_labs', 'nilais', 'moduls', 'tugas'] as $table) {
            $kelas = Kelas::create(['nama_kelas' => $table, 'id_prodi' => 1]);
            DB::table($table)->insert(['id_kelas' => $kelas->id]);

            Livewire::test(ListKelas::class)->callTableAction('delete', $kelas)->assertTableActionHalted('delete');
            Livewire::test(EditKelas::class, ['record' => $kelas->id])->callAction('delete')->assertActionHalted('delete');
            $this->assertDatabaseHas('kelas', ['id' => $kelas->id]);
            $this->assertDatabaseHas($table, ['id_kelas' => $kelas->id]);
        }
    }

    public function test_dosen_cannot_create_edit_or_delete_classes(): void
    {
        $kelas = Kelas::create(['nama_kelas' => 'Reguler A', 'id_prodi' => 1]);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(new Dosen(['nidn' => '123', 'nama_dosen' => 'Dosen']), 'dosen');

        $this->assertTrue(KelasResource::canViewAny());
        $this->assertFalse(KelasResource::canCreate());
        $this->assertFalse(KelasResource::canEdit($kelas));
        $this->assertFalse(KelasResource::canDelete($kelas));
        $this->get('/dosen/kelas/create')->assertForbidden();
        $this->get("/dosen/kelas/{$kelas->id}/edit")->assertForbidden();
    }
}
