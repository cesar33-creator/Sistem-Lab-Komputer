<?php

namespace Tests\Feature;

use App\Filament\Resources\NilaiResource\Pages\ListNilais;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class NilaiMahasiswaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_prodi')->nullable()->default(1);
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
            $table->unsignedBigInteger('id_prodi')->nullable()->default(1);
        });
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_kelas');
        });
        Schema::create('mata_kuliahs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_matkul');
        });
        Schema::create('nilais', function (Blueprint $table): void {
            $table->id();
            $table->string('nim')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_matkul')->nullable();
            $table->unsignedTinyInteger('semester')->nullable();
            $table->decimal('nilai_modul', 5, 2)->nullable();
            $table->decimal('nilai_tugas', 5, 2);
            $table->decimal('nilai_uts', 5, 2);
            $table->decimal('nilai_uas', 5, 2);
            $table->decimal('nilai_akhir', 5, 2);
            $table->string('grade')->nullable();
            $table->timestamps();
        });
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->string('nama_kelas');
            $table->string('nidn_dosen');
        });

        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Andi', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_kelas' => 1],
        ]);
        DB::table('mata_kuliahs')->insert([
            ['id' => 1, 'nama_matkul' => 'Basis Data'],
            ['id' => 2, 'nama_matkul' => 'Pemrograman Web'],
            ['id' => 3, 'nama_matkul' => 'Nilai Mahasiswa Lain'],
        ]);
        DB::table('dosens')->insert(['nidn' => '123', 'nama_dosen' => 'Dosen']);
        DB::table('kelas')->insert(['id' => 1, 'nama_kelas' => 'Kelas A']);
        DB::table('jadwal_labs')->insert(['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Kelas A', 'nidn_dosen' => '123']);
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::query()->findOrFail('001'), 'mahasiswa');
    }

    public function test_student_sees_only_own_saved_grades_and_summary(): void
    {
        $this->insertGrade('001', 1, 80, 85, 78, 82, 81, 'B');
        $this->insertGrade('001', 2, 70, 70, 70, 70, 70, 'C');
        $this->insertGrade('002', 3, 100, 100, 100, 100, 100, 'A');

        $page = Livewire::test(ListNilais::class)
            ->assertSee('Nilai Praktikum')
            ->assertSee('Bobot: Modul 20%, Tugas 20%, UTS 30%, UAS 30%')
            ->assertSee('Basis Data')
            ->assertSee('Pemrograman Web')
            ->assertSee('75.5')
            ->assertSee('Grade C')
            ->assertSee('81')
            ->assertSee('70')
            ->assertDontSee('Nilai Mahasiswa Lain')
            ->assertDontSee('Input Nilai');

        $summary = $page->get('studentGradeSummary');
        $this->assertSame(75.5, $summary['average']);
        $this->assertSame('C', $summary['averageGrade']);
        $this->assertSame(1, (int) $summary['highest']->id_matkul);
        $this->assertSame(2, (int) $summary['lowest']->id_matkul);

        $page->call('$refresh')->assertSee('Basis Data')->assertDontSee('Nilai Mahasiswa Lain');
    }

    public function test_empty_state_and_zero_scores_are_not_confused(): void
    {
        Livewire::test(ListNilais::class)
            ->assertSee('Belum ada nilai praktikum yang tersedia.')
            ->assertSee('Belum ada nilai');

        $this->insertGrade('001', 1, 0, 0, 0, 0, 0, 'E');
        $page = Livewire::test(ListNilais::class)->assertSee('Basis Data')->assertSee('Grade E');
        $summary = $page->get('studentGradeSummary');
        $this->assertSame(0.0, $summary['average']);
        $this->assertSame('E', $summary['averageGrade']);
    }

    public function test_grade_subheading_matches_schedule_text_size_and_updates_with_semester(): void
    {
        Livewire::test(ListNilais::class)
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Semua Semester · Bobot: Modul 20%, Tugas 20%, UTS 30%, UAS 30%</span>')
            ->set('studentSemester', '2')
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Semester 2 Genap · Bobot: Modul 20%, Tugas 20%, UTS 30%, UAS 30%</span>');
    }

    public function test_student_cannot_create_or_edit_any_grades(): void
    {
        $ownId = $this->insertGrade('001', 1, 80, 80, 80, 80, 80, 'B');
        $otherId = $this->insertGrade('002', 2, 90, 90, 90, 90, 90, 'A');

        $this->get('/mahasiswa/nilais/create')->assertForbidden();
        $this->get("/mahasiswa/nilais/{$ownId}/edit")->assertForbidden();
        $this->get("/mahasiswa/nilais/{$otherId}/edit")->assertNotFound();
    }

    public function test_instructor_saved_grade_is_shown_to_correct_student(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');

        Livewire::test(ListNilais::class)
            ->set('selectedSemester', '1')
            ->call('loadClass')
            ->set('scores.001', ['modul' => 90, 'tugas' => 80, 'uts' => 70, 'uas' => 80])
            ->call('saveGrades')
            ->assertHasNoErrors();

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::query()->findOrFail('001'), 'mahasiswa');
        $page = Livewire::test(ListNilais::class)
            ->assertSee('Basis Data')
            ->assertSee('79')
            ->assertSee('Grade C');

        $summary = $page->get('studentGradeSummary');
        $this->assertSame(79.0, $summary['average']);
        $this->assertSame('C', $summary['averageGrade']);

        $this->actingAs(Mahasiswa::query()->findOrFail('002'), 'mahasiswa');
        Livewire::test(ListNilais::class)
            ->assertDontSee('Basis Data')
            ->assertSee('Belum ada nilai praktikum yang tersedia.');
    }

    public function test_semester_filter_limits_grades_and_summary_to_current_student(): void
    {
        $this->insertGrade('001', 1, 0, 0, 0, 0, 0, 'E', 1);
        $this->insertGrade('001', 2, 80, 80, 80, 80, 80, 'B', 2);
        $this->insertGrade('001', 3, 70, 70, 70, 70, 70, 'C');
        $this->insertGrade('002', 3, 100, 100, 100, 100, 100, 'A', 1);

        $page = Livewire::test(ListNilais::class)
            ->assertSee('Semua Semester')
            ->set('studentSemester', '1')
            ->assertSee('Semester 1 Ganjil')
            ->assertSee('Basis Data')
            ->assertDontSee('Pemrograman Web')
            ->assertDontSee('Nilai Mahasiswa Lain');
        $this->assertSame(0.0, $page->get('studentGradeSummary')['average']);

        $page->set('studentSemester', '2')
            ->assertSee('Semester 2 Genap')
            ->assertSee('Pemrograman Web')
            ->assertDontSee('Basis Data');
        $this->assertSame(80.0, $page->get('studentGradeSummary')['average']);

        $page->set('studentSemester', 'unknown')
            ->assertSee('Semester belum ditentukan')
            ->assertSee('Nilai Mahasiswa Lain')
            ->assertDontSee('Basis Data');
        $this->assertSame(70.0, $page->get('studentGradeSummary')['average']);
    }

    public function test_moved_legacy_grade_appears_in_selected_semester(): void
    {
        $this->insertGrade('001', 1, 80, 80, 80, 80, 80, 'B');
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');

        Livewire::test(ListNilais::class)
            ->set('selectedSemester', 'unknown')->call('loadClass')
            ->mountAction('moveLegacyGrades')->setActionData(['semester' => '1'])
            ->callMountedAction()->assertActionNotMounted('moveLegacyGrades');

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::query()->findOrFail('001'), 'mahasiswa');
        Livewire::test(ListNilais::class)
            ->set('studentSemester', '1')->assertSee('Basis Data')->assertSee('Grade B')
            ->set('studentSemester', 'unknown')->assertDontSee('Basis Data');
    }

    private function insertGrade(string $nim, int $course, float $modul, float $tugas, float $uts, float $uas, float $final, string $grade, ?int $semester = null): int
    {
        return DB::table('nilais')->insertGetId([
            'nim' => $nim,
            'id_kelas' => 1,
            'id_matkul' => $course,
            'semester' => $semester,
            'nilai_modul' => $modul,
            'nilai_tugas' => $tugas,
            'nilai_uts' => $uts,
            'nilai_uas' => $uas,
            'nilai_akhir' => $final,
            'grade' => $grade,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
