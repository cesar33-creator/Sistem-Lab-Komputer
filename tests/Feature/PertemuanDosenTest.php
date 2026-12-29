<?php

namespace Tests\Feature;

use App\Filament\Resources\PertemuanResource;
use App\Filament\Resources\PertemuanResource\Pages\CreatePertemuan;
use App\Filament\Resources\PertemuanResource\Pages\EditPertemuan;
use App\Filament\Resources\PertemuanResource\Pages\ListPertemuans;
use App\Models\Dosen;
use App\Models\Pertemuan;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PertemuanDosenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
        });
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_kelas');
        });
        Schema::create('mata_kuliahs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_matkul');
        });
        Schema::create('ruangans', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_ruangan');
        });
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->unsignedBigInteger('id_ruangan');
            $table->string('nama_kelas');
            $table->string('nidn_dosen');
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });
        Schema::create('pertemuans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_jadwal');
            $table->integer('pertemuan_ke');
            $table->date('tanggal');
            $table->timestamps();
        });
        Schema::create('absensis', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('id_pertemuan')->constrained('pertemuans')->cascadeOnDelete();
            $table->string('nim');
        });
        DB::table('dosens')->insert([['nidn' => '123', 'nama_dosen' => 'Dosen'], ['nidn' => '999', 'nama_dosen' => 'Lain']]);
        DB::table('kelas')->insert([['id' => 1, 'nama_kelas' => 'Reguler A'], ['id' => 2, 'nama_kelas' => 'Reguler B']]);
        DB::table('mata_kuliahs')->insert([['id' => 1, 'nama_matkul' => 'Basis Data'], ['id' => 2, 'nama_matkul' => 'Pemrograman']]);
        DB::table('ruangans')->insert(['id' => 1, 'nama_ruangan' => 'Lab']);
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'nama_kelas' => 'Reguler A', 'nidn_dosen' => '123', 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 2, 'id_kelas' => 1, 'id_matkul' => 2, 'id_ruangan' => 1, 'nama_kelas' => 'Reguler A', 'nidn_dosen' => '123', 'hari' => 'Selasa', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 3, 'id_kelas' => 2, 'id_matkul' => 1, 'id_ruangan' => 1, 'nama_kelas' => 'Reguler B', 'nidn_dosen' => '999', 'hari' => 'Rabu', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
        ]);
        DB::table('pertemuans')->insert([
            ['id' => 1, 'id_jadwal' => 1, 'pertemuan_ke' => 1, 'tanggal' => '2026-12-28'],
            ['id' => 2, 'id_jadwal' => 3, 'pertemuan_ke' => 1, 'tanggal' => '2026-12-28'],
        ]);

        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
    }

    public function test_resource_is_registered_only_for_instructor_access(): void
    {
        $this->assertContains(PertemuanResource::class, Filament::getPanel('dosen')->getResources());
        $this->assertNotContains(PertemuanResource::class, Filament::getPanel('mahasiswa')->getResources());
        $this->assertTrue(PertemuanResource::shouldRegisterNavigation());
        $this->assertTrue(PertemuanResource::canCreate());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->assertFalse(PertemuanResource::shouldRegisterNavigation());
        $this->assertFalse(PertemuanResource::canViewAny());
        $this->assertFalse(PertemuanResource::canCreate());
        $this->actingAs(new User(['name' => 'Admin']), 'web');
        $this->get('/admin/pertemuans')->assertForbidden();
        $this->get('/admin/pertemuans/create')->assertForbidden();
    }

    public function test_list_and_create_options_are_scoped_to_lecturer(): void
    {
        Livewire::test(ListPertemuans::class)->assertCanSeeTableRecords([Pertemuan::findOrFail(1)])
            ->assertCanNotSeeTableRecords([Pertemuan::findOrFail(2)]);

        Livewire::test(CreatePertemuan::class)
            ->assertFormFieldExists('id_jadwal', fn (Select $field): bool => count($field->getOptions()) === 2
                && array_key_exists(1, $field->getOptions())
                && array_key_exists(2, $field->getOptions()))
            ->fillForm(['id_jadwal' => 2, 'pertemuan_ke' => 2, 'tanggal' => '2026-12-29'])
            ->call('create')->assertHasNoFormErrors();
        $this->assertDatabaseHas('pertemuans', ['id_jadwal' => 2, 'pertemuan_ke' => 2]);
    }

    public function test_cannot_create_or_edit_another_lecturers_meeting(): void
    {
        Livewire::test(CreatePertemuan::class)
            ->fillForm(['id_jadwal' => 3, 'pertemuan_ke' => 2, 'tanggal' => '2026-12-29'])
            ->call('create')->assertHasFormErrors(['id_jadwal']);
        $this->assertDatabaseMissing('pertemuans', ['id_jadwal' => 3, 'pertemuan_ke' => 2]);
        $this->get('/dosen/pertemuans/2/edit')->assertNotFound();
        $this->assertFalse(PertemuanResource::canDelete(Pertemuan::findOrFail(2)));
    }

    public function test_edit_cannot_reassign_schedule(): void
    {
        Livewire::test(EditPertemuan::class, ['record' => 1])
            ->fillForm(['id_jadwal' => 3, 'pertemuan_ke' => 2, 'tanggal' => '2026-12-29'])
            ->call('save')->assertHasFormErrors(['id_jadwal']);
        $this->assertDatabaseHas('pertemuans', ['id' => 1, 'id_jadwal' => 1, 'pertemuan_ke' => 1]);
        Livewire::test(EditPertemuan::class, ['record' => 1])
            ->fillForm(['pertemuan_ke' => 2, 'tanggal' => '2026-12-29'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('pertemuans', ['id' => 1, 'id_jadwal' => 1, 'pertemuan_ke' => 2]);
    }

    public function test_deletion_warns_about_attendance_and_preserves_other_lecturers_meetings(): void
    {
        DB::table('absensis')->insert(['id_pertemuan' => 1, 'nim' => '001']);
        Livewire::test(ListPertemuans::class)
            ->mountTableAction('delete', Pertemuan::findOrFail(1))
            ->assertSee('Deleting this meeting will also delete all associated student attendance records.')
            ->assertSee('Delete')
            ->assertSee('Cancel')
            ->unmountTableAction();
        Livewire::test(EditPertemuan::class, ['record' => 1])
            ->mountAction('delete')
            ->assertSee('Deleting this meeting will also delete all associated student attendance records.')
            ->assertSee('Delete')
            ->assertSee('Cancel')
            ->callMountedAction();
        $this->assertDatabaseMissing('pertemuans', ['id' => 1]);
        $this->assertDatabaseMissing('absensis', ['id_pertemuan' => 1]);
        $this->assertDatabaseHas('pertemuans', ['id' => 2]);
    }

    public function test_bulk_delete_warning_uses_english_and_can_be_cancelled(): void
    {
        DB::table('absensis')->insert(['id_pertemuan' => 1, 'nim' => '001']);
        Livewire::test(ListPertemuans::class)
            ->mountTableBulkAction('delete', [Pertemuan::findOrFail(1)])
            ->assertSee('Deleting the selected meetings will also delete all associated student attendance records.')
            ->assertSee('Delete')
            ->assertSee('Cancel')
            ->call('unmountTableBulkAction');

        $this->assertDatabaseHas('pertemuans', ['id' => 1]);
        $this->assertDatabaseHas('absensis', ['id_pertemuan' => 1]);
    }
}
