<?php

namespace Tests\Feature;

use App\Filament\Resources\DosenResource\Pages\CreateDosen;
use App\Filament\Resources\DosenResource\Pages\EditDosen;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DosenAdminFormTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
            $table->timestamps();
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
            $table->string('email');
            $table->string('no_hp')->nullable();
            $table->string('bidang_keahlian')->nullable();
            $table->unsignedBigInteger('id_prodi');
            $table->timestamps();
        });
        DB::table('program_studis')->insert([
            ['id' => 1, 'nama_prodi' => 'Informatika'],
            ['id' => 2, 'nama_prodi' => 'Sistem Informasi'],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
    }

    public function test_admin_can_create_and_edit_expertise_independently_of_program_studi(): void
    {
        Livewire::test(CreateDosen::class)
            ->assertSee('Bidang Keahlian')
            ->assertSee('Program Studi')
            ->assertDontSee('Bidang Keahlian / Program Studi')
            ->fillForm([
                'nidn' => '1234567890',
                'nama_dosen' => 'Dosen Satu',
                'email' => 'dosen@example.test',
                'bidang_keahlian' => 'Kecerdasan Buatan',
                'id_prodi' => 1,
            ])->call('create')->assertHasNoFormErrors();

        $this->assertDatabaseHas('dosens', [
            'nidn' => '1234567890',
            'bidang_keahlian' => 'Kecerdasan Buatan',
            'id_prodi' => 1,
        ]);

        Livewire::test(EditDosen::class, ['record' => '1234567890'])
            ->assertFormSet(['bidang_keahlian' => 'Kecerdasan Buatan', 'id_prodi' => 1])
            ->fillForm(['bidang_keahlian' => 'Keamanan Jaringan', 'id_prodi' => 2])
            ->call('save')->assertHasNoFormErrors();

        $this->assertDatabaseHas('dosens', [
            'nidn' => '1234567890',
            'bidang_keahlian' => 'Keamanan Jaringan',
            'id_prodi' => 2,
        ]);
    }

    public function test_expertise_is_optional_and_limited_to_the_column_length(): void
    {
        $data = [
            'nidn' => '1234567890',
            'nama_dosen' => 'Dosen Satu',
            'email' => 'dosen@example.test',
            'id_prodi' => 1,
        ];

        Livewire::test(CreateDosen::class)
            ->fillForm($data + ['bidang_keahlian' => str_repeat('a', 256)])
            ->call('create')->assertHasFormErrors(['bidang_keahlian']);

        Livewire::test(CreateDosen::class)
            ->fillForm($data)
            ->call('create')->assertHasNoFormErrors();

        $this->assertDatabaseHas('dosens', ['nidn' => '1234567890', 'bidang_keahlian' => null, 'id_prodi' => 1]);
    }
}
