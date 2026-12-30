<?php

namespace Tests\Feature;

use App\Filament\Resources\MahasiswaResource\Pages\CreateMahasiswa;
use App\Filament\Resources\MahasiswaResource\Pages\EditMahasiswa;
use App\Models\Mahasiswa;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MahasiswaAdminFormTest extends TestCase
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
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->string('email');
            $table->string('no_hp')->nullable();
            $table->integer('angkatan');
            $table->integer('semester');
            $table->foreignId('id_prodi');
            $table->foreignId('id_kelas')->nullable();
            $table->string('nidn_wali')->nullable();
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
        DB::table('dosens')->insert(['nidn' => '123', 'nama_dosen' => 'Dosen']);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
    }

    public function test_create_and_edit_class_options_show_program_studi_and_preserve_class_id(): void
    {
        $options = [1 => 'Reguler A - Teknik Informatika', 2 => 'Reguler A - Sistem Informasi'];

        Livewire::test(CreateMahasiswa::class)
            ->assertFormFieldExists('id_kelas', fn (Select $field): bool => $field->getOptions() === $options
                && $field->getSearchResults('Reguler') === $options)
            ->fillForm([
                'nim' => '001', 'nama_lengkap' => 'Mahasiswa', 'email' => 'mhs@example.com',
                'id_prodi' => 2, 'angkatan' => 2025, 'semester' => 1, 'id_kelas' => 2, 'nidn_wali' => '123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mahasiswas', ['nim' => '001', 'id_kelas' => 2]);
        $student = Mahasiswa::findOrFail('001');
        Livewire::test(EditMahasiswa::class, ['record' => $student->getKey()])
            ->assertFormSet(['id_kelas' => 2])
            ->assertFormFieldExists('id_kelas', fn (Select $field): bool => $field->getOptions() === $options
                && $field->getOptionLabel() === 'Reguler A - Sistem Informasi')
            ->fillForm(['id_kelas' => 1])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertDatabaseHas('mahasiswas', ['nim' => '001', 'id_kelas' => 1]);
    }
}
