<?php

namespace Tests\Feature;

use App\Filament\EditBiodataMahasiswa;
use App\Models\Mahasiswa;
use DOMDocument;
use DOMXPath;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class EditBiodataMahasiswaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
        });
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->foreignId('id_prodi')->constrained('program_studis');
            $table->unsignedSmallInteger('angkatan');
            $table->unsignedTinyInteger('semester');
            $table->string('nidn_wali')->nullable();
            $table->foreign('nidn_wali')->references('nidn')->on('dosens');
            $table->timestamps();
        });

        DB::table('program_studis')->insert([
            ['id' => 1, 'nama_prodi' => 'Informatika'],
            ['id' => 2, 'nama_prodi' => 'Sistem Informasi'],
        ]);
        DB::table('dosens')->insert([
            ['nidn' => '123', 'nama_dosen' => 'Dosen Pertama'],
            ['nidn' => '456', 'nama_dosen' => 'Dosen Kedua'],
        ]);
        DB::table('mahasiswas')->insert([
            ['nim' => '1001', 'nama_lengkap' => 'Mahasiswa Satu', 'id_prodi' => 1, 'angkatan' => 2022, 'semester' => 3, 'nidn_wali' => '123'],
            ['nim' => '1002', 'nama_lengkap' => 'Mahasiswa Dua', 'id_prodi' => 1, 'angkatan' => 2023, 'semester' => 2, 'nidn_wali' => null],
        ]);

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('1001'), 'mahasiswa');
    }

    public function test_student_can_update_only_their_own_profile_and_cannot_change_nim(): void
    {
        $this->get('/mahasiswa/profile')->assertOk()->assertSeeLivewire(EditBiodataMahasiswa::class);

        Livewire::test(EditBiodataMahasiswa::class)
            ->assertFormSet([
                'nama_lengkap' => 'Mahasiswa Satu',
                'nim' => '1001',
                'id_prodi' => 1,
                'angkatan' => 2022,
                'semester' => 3,
                'nidn_wali' => '123',
            ])
            ->assertFormFieldIsDisabled('nim')
            ->fillForm([
                'nama_lengkap' => 'Nama Baru',
                'id_prodi' => 2,
                'angkatan' => 2024,
                'semester' => 8,
                'nidn_wali' => '456',
            ])
            ->set('data.nim', '1002')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mahasiswas', [
            'nim' => '1001', 'nama_lengkap' => 'Nama Baru', 'id_prodi' => 2,
            'angkatan' => 2024, 'semester' => 8, 'nidn_wali' => '456',
        ]);
        $this->assertDatabaseHas('mahasiswas', [
            'nim' => '1002', 'nama_lengkap' => 'Mahasiswa Dua', 'id_prodi' => 1,
            'angkatan' => 2023, 'semester' => 2, 'nidn_wali' => null,
        ]);
        $this->assertSame(2, DB::table('mahasiswas')->count());
    }

    public function test_advisor_may_be_cleared_and_semester_one_is_valid(): void
    {
        Livewire::test(EditBiodataMahasiswa::class)
            ->fillForm(['semester' => 1, 'nidn_wali' => null])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('mahasiswas', ['nim' => '1001', 'semester' => 1, 'nidn_wali' => null]);
    }

    public function test_required_name_and_invalid_program_and_advisor_are_rejected(): void
    {
        Livewire::test(EditBiodataMahasiswa::class)
            ->fillForm(['nama_lengkap' => '', 'id_prodi' => 999, 'nidn_wali' => 'missing'])
            ->call('save')
            ->assertHasFormErrors(['nama_lengkap', 'id_prodi', 'nidn_wali']);

        $this->assertOriginalProfile();
    }

    public function test_semester_and_year_must_be_in_the_allowed_range(): void
    {
        foreach ([
            ['semester' => 0, 'angkatan' => 1900],
            ['semester' => 9, 'angkatan' => 2156],
            ['semester' => 1.5, 'angkatan' => 'invalid'],
        ] as $invalid) {
            Livewire::test(EditBiodataMahasiswa::class)
                ->fillForm($invalid)
                ->call('save')
                ->assertHasFormErrors(['semester', 'angkatan']);
            $this->assertOriginalProfile();
        }
    }

    public function test_profile_requires_student_authentication(): void
    {
        auth('mahasiswa')->logout();

        $this->get('/mahasiswa/profile')->assertRedirect();
    }

    public function test_user_menu_links_to_student_profile(): void
    {
        $response = $this->get('/mahasiswa/profile')->assertOk();
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);
        $links = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " fi-user-menu ")]//a'
        );

        $matchingLinks = [];
        foreach ($links as $link) {
            if ($link->getAttribute('href') === url('/mahasiswa/profile') && trim($link->textContent) === 'Mahasiswa Satu') {
                $matchingLinks[] = $link;
            }
        }

        $this->assertNotEmpty($matchingLinks, 'The user menu should display the student name as a link to the profile.');
    }

    public function test_sidebar_and_profile_form_show_expected_student_fields(): void
    {
        $response = $this->get('/mahasiswa/profile')->assertOk()
            ->assertSee('<span class="text-sm text-gray-500 dark:text-gray-400">Perbarui data diri kamu. NIM tidak dapat diubah.</span>', false)
            ->assertSee('Mahasiswa Satu')->assertSee('1001')
            ->assertSee('Nama Lengkap')->assertSee('Program Studi')
            ->assertSee('Angkatan')->assertSee('Semester')->assertSee('Dosen Wali')
            ->assertSee('Batal')->assertSee('Simpan Perubahan');
        $document = new DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new DOMXPath($document);
        $links = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " fi-sidebar ")]//a');
        $matchingLinks = [];
        foreach ($links as $link) {
            if ($link->getAttribute('href') === url('/mahasiswa/profile') && str_contains($link->textContent, 'Edit Biodata')) {
                $matchingLinks[] = $link;
            }
        }

        $this->assertNotEmpty($matchingLinks, 'The student sidebar should link to Edit Biodata.');
    }

    private function assertOriginalProfile(): void
    {
        $this->assertDatabaseHas('mahasiswas', [
            'nim' => '1001', 'nama_lengkap' => 'Mahasiswa Satu', 'id_prodi' => 1,
            'angkatan' => 2022, 'semester' => 3, 'nidn_wali' => '123',
        ]);
    }
}
