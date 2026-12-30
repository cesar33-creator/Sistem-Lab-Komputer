<?php

namespace Tests\Feature;

use App\Filament\Resources\JadwalLabResource\Pages\CreateJadwalLab;
use App\Filament\Resources\JadwalLabResource\Pages\EditJadwalLab;
use App\Models\JadwalLab;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class JadwalLabAdminFormTest extends TestCase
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
            $table->foreignId('id_prodi');
            $table->timestamps();
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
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
            $table->foreignId('id_kelas');
            $table->string('nama_kelas');
            $table->foreignId('id_matkul');
            $table->foreignId('id_ruangan');
            $table->string('nidn_dosen')->nullable();
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->timestamps();
        });
        DB::table('program_studis')->insert([
            ['id' => 1, 'nama_prodi' => 'Teknik Informatika'],
            ['id' => 2, 'nama_prodi' => 'Sistem Informasi'],
        ]);
        DB::table('kelas')->insert([
            ['id' => 1, 'nama_kelas' => 'Reguler A', 'id_prodi' => 1],
            ['id' => 2, 'nama_kelas' => 'Reguler A', 'id_prodi' => 2],
        ]);
        DB::table('mata_kuliahs')->insert(['id' => 1, 'nama_matkul' => 'Basis Data']);
        DB::table('ruangans')->insert(['id' => 1, 'nama_ruangan' => 'Lab 1']);
        DB::table('dosens')->insert(['nidn' => '123', 'nama_dosen' => 'Dosen']);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
    }

    public function test_create_and_edit_class_options_show_program_studi_and_save_class_id(): void
    {
        $options = [1 => 'Reguler A - Teknik Informatika', 2 => 'Reguler A - Sistem Informasi'];

        Livewire::test(CreateJadwalLab::class)
            ->assertFormFieldExists('id_kelas', fn (Select $field): bool => $field->getOptions() === $options)
            ->set('data.id_kelas', 2)
            ->assertFormSet(['id_kelas' => 2, 'nama_kelas' => 'Reguler A'])
            ->fillForm([
                'id_matkul' => 1, 'id_ruangan' => 1, 'nidn_dosen' => '123',
                'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $jadwal = JadwalLab::query()->sole();
        $this->assertSame(2, (int) $jadwal->id_kelas);
        $this->assertSame('Reguler A', $jadwal->nama_kelas);

        Livewire::test(EditJadwalLab::class, ['record' => $jadwal->id])
            ->assertFormSet(['id_kelas' => 2, 'nama_kelas' => 'Reguler A'])
            ->assertFormFieldExists('id_kelas', fn (Select $field): bool => $field->getOptions() === $options)
            ->set('data.id_kelas', 1)
            ->assertFormSet(['nama_kelas' => 'Reguler A'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('jadwal_labs', ['id' => $jadwal->id, 'id_kelas' => 1, 'nama_kelas' => 'Reguler A']);
    }
}
