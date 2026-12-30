<?php

namespace Tests\Feature;

use App\Filament\Resources\NilaiResource\Pages\ListNilais;
use App\Models\Dosen;
use App\Models\JadwalLab;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class NilaiDosenTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
            $table->unsignedBigInteger('id_prodi')->nullable()->default(1);
        });
        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('kelas', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_kelas');
            $table->unsignedBigInteger('id_prodi')->nullable();
        });
        Schema::create('mata_kuliahs', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_matkul');
        });
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_prodi')->nullable()->default(1);
        });
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->string('nama_kelas');
            $table->string('nidn_dosen')->nullable();
        });
        Schema::create('nilais', function (Blueprint $table): void {
            $table->id();
            $table->string('nim');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->unsignedTinyInteger('semester')->nullable();
            $table->decimal('nilai_modul', 5, 2)->nullable();
            $table->decimal('nilai_tugas', 5, 2)->nullable();
            $table->decimal('nilai_uts', 5, 2)->nullable();
            $table->decimal('nilai_uas', 5, 2)->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('grade')->nullable();
            $table->timestamps();
            $table->unique(['nim', 'id_kelas', 'id_matkul', 'semester']);
        });

        DB::table('dosens')->insert([
            ['nidn' => '123', 'nama_dosen' => 'Dosen Pertama'],
            ['nidn' => '999', 'nama_dosen' => 'Dosen Lain'],
        ]);
        DB::table('kelas')->insert([
            ['id' => 1, 'nama_kelas' => 'Kelas A'],
            ['id' => 2, 'nama_kelas' => 'Kelas B'],
        ]);
        DB::table('mata_kuliahs')->insert([
            ['id' => 1, 'nama_matkul' => 'Basis Data'],
            ['id' => 2, 'nama_matkul' => 'Sistem Operasi'],
        ]);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Kelas A', 'nidn_dosen' => '123'],
            ['id_kelas' => 2, 'id_matkul' => 2, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => '999'],
        ]);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Andi', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_kelas' => 1],
            ['nim' => '003', 'nama_lengkap' => 'Citra', 'id_kelas' => 1],
            ['nim' => '004', 'nama_lengkap' => 'Dewi', 'id_kelas' => 1],
            ['nim' => '005', 'nama_lengkap' => 'Eka', 'id_kelas' => 1],
            ['nim' => '006', 'nama_lengkap' => 'Farah', 'id_kelas' => 1],
            ['nim' => '007', 'nama_lengkap' => 'Gilang', 'id_kelas' => 1],
            ['nim' => '008', 'nama_lengkap' => 'Hana', 'id_kelas' => 1],
            ['nim' => '009', 'nama_lengkap' => 'Indah', 'id_kelas' => 1],
            ['nim' => '010', 'nama_lengkap' => 'Joko', 'id_kelas' => 1],
            ['nim' => '999', 'nama_lengkap' => 'Mahasiswa Kelas Lain', 'id_kelas' => 2],
        ]);

        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
    }

    public function test_saves_weighted_scores_and_updates_existing_grade(): void
    {
        $scores = [
            '001' => ['modul' => 100, 'tugas' => 80, 'uts' => 70, 'uas' => 60],
            '002' => $this->score(85),
            '003' => $this->score(84.99),
            '004' => $this->score(80),
            '005' => $this->score(65),
            '006' => $this->score(64.99),
            '007' => $this->score(50),
            '008' => $this->score(49.99),
            '009' => $this->score(79.99),
            '010' => $this->score(0),
        ];

        $page = $this->gradePage()
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Isi nilai modul, tugas, UTS, dan UAS. Nilai akhir dan grade dihitung otomatis.</span>')
            ->set('selectedClass', '1:1')
            ->call('loadClass')
            ->set('scores', $scores)
            ->call('saveGrades')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('nilais', 10);
        foreach ([
            '001' => [75, 'C'], '002' => [85, 'A'], '003' => [84.99, 'B'],
            '004' => [80, 'B'], '005' => [65, 'C'], '006' => [64.99, 'D'],
            '007' => [50, 'D'], '008' => [49.99, 'E'],
            '009' => [79.99, 'C'], '010' => [0, 'E'],
        ] as $nim => [$final, $grade]) {
            $this->assertDatabaseHas('nilais', [
                'nim' => $nim, 'id_kelas' => 1, 'id_matkul' => 1,
                'nilai_akhir' => $final, 'grade' => $grade,
            ]);
        }
        $this->assertDatabaseHas('nilais', [
            'nim' => '001', 'nilai_modul' => 100, 'nilai_tugas' => 80,
            'nilai_uts' => 70, 'nilai_uas' => 60,
        ]);
        $summary = $page->get('summary');
        $this->assertSame(6, $summary['passed']);
        $this->assertSame(10, $summary['graded']);
        $this->assertSame(['A' => 1, 'B' => 2, 'C' => 3, 'D' => 2, 'E' => 2], $summary['counts']);

        $page->set('scores.001', $this->score(100))
            ->call('saveGrades')
            ->assertHasNoErrors();
        $this->assertDatabaseCount('nilais', 10);
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'nilai_akhir' => 100, 'grade' => 'A']);
    }

    public function test_class_dropdown_shows_program_and_distinct_own_schedule_names(): void
    {
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->where('id', 1)->update(['id_prodi' => 1]);
        DB::table('jadwal_labs')->where('id_kelas', 1)->update(['nama_kelas' => '2026-IF-A2']);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A3', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Kelas A', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Jadwal Dosen Lain', 'nidn_dosen' => '999'],
        ]);

        $page = $this->gradePage()->assertSee('Kelas A · Teknik Informatika · 2026-IF-A2, 2026-IF-A3');

        $this->assertSame(
            ['1:1' => 'Basis Data · Kelas A · Teknik Informatika · 2026-IF-A2, 2026-IF-A3'],
            $page->instance()->classOptions,
        );
    }

    public function test_only_assigned_classes_and_their_students_are_visible(): void
    {
        $this->gradePage()
            ->set('selectedClass', '1:1')
            ->call('loadClass')
            ->assertSee('Basis Data')
            ->assertSee('Andi')
            ->assertDontSee('Sistem Operasi')
            ->assertDontSee('Mahasiswa Kelas Lain');
    }

    public function test_grades_include_students_from_other_programs_in_assigned_class(): void
    {
        DB::table('mahasiswas')->insert([
            ['nim' => '777', 'nama_lengkap' => 'Mahasiswa Sistem Informasi', 'id_kelas' => 1, 'id_prodi' => 2],
        ]);

        $this->gradePage()
            ->assertSee('Mahasiswa Sistem Informasi')
            ->assertSee('Andi')
            ->assertDontSee('Mahasiswa Kelas Lain')
            ->set('scores.999', $this->score(80))
            ->set('scores.777', $this->score(90))
            ->call('saveGrades')->assertHasErrors(['scores']);
        $this->assertDatabaseCount('nilais', 0);

        $this->gradePage()->set('scores.777', $this->score(90))->call('saveGrades')->assertHasNoErrors();
        $this->assertDatabaseHas('nilais', ['nim' => '777', 'nilai_akhir' => 90]);
        $this->assertDatabaseMissing('nilais', ['nim' => '999']);

        $this->insertLegacyGrade('001', 1, 1, 70);
        $this->insertLegacyGrade('777', 1, 1, 80);
        $this->gradePage()->set('selectedSemester', 'unknown')->call('loadClass')
            ->mountAction('moveLegacyGrades')->setActionData(['semester' => '2'])
            ->callMountedAction()->assertActionNotMounted('moveLegacyGrades');
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => 2]);
        $this->assertDatabaseHas('nilais', ['nim' => '777', 'semester' => 2]);
    }

    public function test_url_selection_loads_an_owned_class_and_allowed_semester(): void
    {
        DB::table('jadwal_labs')->insert([
            'id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => '123',
        ]);

        Livewire::withQueryParams(['selectedClass' => '2:1', 'selectedSemester' => '4'])
            ->test(ListNilais::class)
            ->assertSet('selectedClass', '2:1')
            ->assertSet('selectedSemester', '4')
            ->assertSet('loadedClass', '2:1')
            ->assertSet('loadedSemester', '4')
            ->assertSee('Mahasiswa Kelas Lain');

        Livewire::withQueryParams(['selectedClass' => '1:1', 'selectedSemester' => 'unknown'])
            ->test(ListNilais::class)
            ->assertSet('selectedSemester', 'unknown')
            ->assertSet('loadedSemester', 'unknown');
    }

    public function test_url_selection_rejects_unowned_classes_and_invalid_semesters(): void
    {
        Livewire::withQueryParams(['selectedClass' => '2:2', 'selectedSemester' => '2'])
            ->test(ListNilais::class)
            ->assertSet('selectedClass', '1:1')
            ->assertSet('selectedSemester', '2')
            ->assertSet('loadedClass', '1:1')
            ->assertDontSee('Mahasiswa Kelas Lain');

        Livewire::withQueryParams(['selectedClass' => '1:1', 'selectedSemester' => '9'])
            ->test(ListNilais::class)
            ->assertSet('selectedClass', '1:1')
            ->assertSet('selectedSemester', '')
            ->assertSet('loadedClass', null);
    }

    public function test_url_selection_preserves_the_default_without_query_parameters(): void
    {
        Livewire::test(ListNilais::class)
            ->assertSet('selectedClass', '1:1')
            ->assertSet('selectedSemester', '')
            ->assertSet('loadedClass', null);
    }

    public function test_cannot_load_another_instructors_class(): void
    {
        $page = $this->gradePage()->set('selectedClass', '2:2');
        try {
            $page->call('loadClass');
            $this->fail('Another instructor\'s class must not be loaded.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame('App\Models\JadwalLab', $exception->getModel());
        }
        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_switching_classes_preserves_unsaved_edits_until_reset(): void
    {
        DB::table('jadwal_labs')->insert([
            'id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => '123',
        ]);

        $page = $this->gradePage()
            ->set('selectedClass', '1:1')
            ->call('loadClass')
            ->set('scores.001', $this->score(80))
            ->call('saveGrades')
            ->assertHasNoErrors()
            ->set('scores.001.modul', 97)
            ->set('selectedClass', '2:1')
            ->call('loadClass')
            ->assertSet('selectedClass', '1:1')
            ->assertSet('loadedClass', '1:1')
            ->assertSet('scores.001.modul', 97)
            ->assertSee('Andi')
            ->assertDontSee('Mahasiswa Kelas Lain');

        $this->assertDatabaseHas('nilais', ['nim' => '001', 'nilai_modul' => 80]);

        $page->call('resetScores')
            ->assertSet('scores.001.modul', '80')
            ->set('selectedClass', '2:1')
            ->call('loadClass')
            ->assertSet('loadedClass', '2:1')
            ->assertSee('Mahasiswa Kelas Lain')
            ->assertDontSee('Andi')
            ->set('selectedClass', '1:1')
            ->call('loadClass')
            ->assertSet('scores.001.modul', '80');
    }

    public function test_cannot_save_or_export_using_a_tampered_class_selection(): void
    {
        $this->gradePage()
            ->set('selectedClass', '2:2')
            ->call('saveGrades')
            ->assertHasErrors(['selectedClass'])
            ->call('exportPdf')
            ->assertHasErrors(['selectedClass']);

        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_rejects_a_student_from_another_class(): void
    {
        $this->gradePage()
            ->set('scores.999', $this->score(90))
            ->call('saveGrades')
            ->assertHasErrors(['scores']);

        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_partial_scores_are_rejected_without_saving_any_student(): void
    {
        $this->gradePage()
            ->set('scores.001', $this->score(90))
            ->set('scores.002.modul', 75)
            ->call('saveGrades')
            ->assertHasErrors(['scores.002.tugas', 'scores.002.uts', 'scores.002.uas']);

        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_out_of_range_and_non_numeric_scores_are_rejected(): void
    {
        $this->gradePage()
            ->set('scores.001', ['modul' => -1, 'tugas' => 101, 'uts' => 'abc', 'uas' => 0])
            ->call('saveGrades')
            ->assertHasErrors(['scores.001.modul', 'scores.001.tugas', 'scores.001.uts']);

        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_pdf_download_and_validation(): void
    {
        $this->gradePage()
            ->set('scores.001', $this->score(85))
            ->call('exportPdf')
            ->assertFileDownloaded('nilai-praktikum.pdf');

        $this->gradePage()
            ->set('scores.001.modul', 85)
            ->call('exportPdf')
            ->assertHasErrors(['scores.001.tugas']);

        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_semesters_are_separate_and_switching_preserves_unsaved_changes(): void
    {
        $page = $this->gradePage()
            ->set('scores.001', $this->score(80))
            ->call('saveGrades')
            ->set('scores.001.modul', 99)
            ->set('selectedSemester', '2')
            ->call('loadClass')
            ->assertSet('selectedSemester', '1')
            ->assertSet('loadedSemester', '1')
            ->assertSet('scores.001.modul', 99)
            ->call('resetScores')
            ->set('selectedSemester', '2')
            ->call('loadClass')
            ->assertSet('scores.001.modul', '')
            ->set('scores.001', $this->score(90))
            ->call('saveGrades')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => 1, 'nilai_akhir' => 80]);
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => 2, 'nilai_akhir' => 90]);
        $page->set('selectedSemester', '1')->call('loadClass')->assertSet('scores.001.modul', '80');
    }

    public function test_legacy_grades_can_be_updated_but_new_grades_require_a_semester(): void
    {
        DB::table('nilais')->insert([
            'nim' => '001', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => null,
            'nilai_modul' => 70, 'nilai_tugas' => 70, 'nilai_uts' => 70, 'nilai_uas' => 70,
            'nilai_akhir' => 70, 'grade' => 'C', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $page = $this->gradePage()->set('selectedSemester', 'unknown')->call('loadClass')
            ->assertSet('scores.001.modul', '70')
            ->set('scores.001', $this->score(80))
            ->call('saveGrades')->assertHasNoErrors();

        $this->assertDatabaseCount('nilais', 1);
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => null, 'nilai_akhir' => 80]);
        $page->set('scores.001', $this->score(85))
            ->set('scores.002', $this->score(90))
            ->call('saveGrades')->assertHasErrors(['scores']);
        $this->assertDatabaseCount('nilais', 1);
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => null, 'nilai_akhir' => 80]);
    }

    public function test_cannot_save_without_selecting_a_semester(): void
    {
        Livewire::test(ListNilais::class)
            ->call('saveGrades')->assertHasErrors(['selectedClass'])
            ->call('loadClass')->assertHasErrors(['selectedSemester']);
        $this->assertDatabaseCount('nilais', 0);
    }

    public function test_pdf_template_identifies_selected_and_unknown_semesters(): void
    {
        $data = [
            'schedule' => JadwalLab::query()->with(['kelas', 'mataKuliah'])->firstOrFail(),
            'rows' => [],
            'summary' => ['average' => null, 'highest' => null, 'lowest' => null, 'passed' => 0, 'graded' => 0],
        ];
        $this->assertStringContainsString('Semester 2 (Genap)', view('filament.resources.nilai-resource.pages.nilai-pdf', $data + ['semester' => '2'])->render());
        $this->assertStringContainsString('Semester belum ditentukan', view('filament.resources.nilai-resource.pages.nilai-pdf', $data + ['semester' => 'unknown'])->render());
    }

    public function test_instructor_moves_all_legacy_grades_for_selected_class_and_course(): void
    {
        $this->insertLegacyGrade('001', 1, 1, 0);
        $this->insertLegacyGrade('002', 1, 1, 70);
        $this->insertLegacyGrade('999', 1, 1, 85);
        $this->insertLegacyGrade('001', 1, 2, 60);
        $this->insertLegacyGrade('999', 2, 2, 90);

        $this->gradePage()->set('selectedSemester', 'unknown')->call('loadClass')
            ->assertSee('Pindahkan Nilai Lama')
            ->mountAction('moveLegacyGrades')
            ->assertActionMounted('moveLegacyGrades')
            ->setActionData(['semester' => '1'])
            ->callMountedAction()
            ->assertActionNotMounted('moveLegacyGrades')
            ->assertSet('selectedSemester', '1')
            ->assertSet('scores.001.modul', '0');

        $this->assertDatabaseHas('nilais', ['nim' => '001', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => 1, 'nilai_akhir' => 0]);
        $this->assertDatabaseHas('nilais', ['nim' => '002', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => 1, 'nilai_akhir' => 70]);
        $this->assertDatabaseHas('nilais', ['nim' => '999', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => 1, 'nilai_akhir' => 85]);
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'id_kelas' => 1, 'id_matkul' => 2, 'semester' => null]);
        $this->assertDatabaseHas('nilais', ['nim' => '999', 'id_kelas' => 2, 'id_matkul' => 2, 'semester' => null]);
    }

    public function test_move_conflicts_cancel_all_changes_and_identify_conflicting_nim(): void
    {
        $this->insertLegacyGrade('001', 1, 1, 70);
        $this->insertLegacyGrade('002', 1, 1, 80);
        DB::table('nilais')->insert([
            'nim' => '002', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => 1,
            'nilai_modul' => 90, 'nilai_tugas' => 90, 'nilai_uts' => 90, 'nilai_uas' => 90,
            'nilai_akhir' => 90, 'grade' => 'A', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->gradePage()->set('selectedSemester', 'unknown')->call('loadClass')
            ->mountAction('moveLegacyGrades')->setActionData(['semester' => '1'])
            ->callMountedAction()->assertActionHalted('moveLegacyGrades');

        $notification = collect(session('filament.notifications'))->firstWhere('title', 'Pemindahan dibatalkan');
        $this->assertNotNull($notification);
        $this->assertStringContainsString('002', $notification['body']);
        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => null, 'nilai_akhir' => 70]);
        $this->assertDatabaseHas('nilais', ['nim' => '002', 'semester' => null, 'nilai_akhir' => 80]);
        $this->assertDatabaseHas('nilais', ['nim' => '002', 'semester' => 1, 'nilai_akhir' => 90]);
    }

    public function test_move_rejects_duplicate_legacy_grades_and_unsaved_changes(): void
    {
        $this->insertLegacyGrade('001', 1, 1, 70);
        $this->insertLegacyGrade('001', 1, 1, 80);

        $page = $this->gradePage()->set('selectedSemester', 'unknown')->call('loadClass')
            ->set('scores.001.modul', 99)
            ->mountAction('moveLegacyGrades')->setActionData(['semester' => '1'])
            ->callMountedAction()->assertActionHalted('moveLegacyGrades')
            ->assertSet('scores.001.modul', 99)
            ->unmountAction()
            ->call('resetScores')
            ->mountAction('moveLegacyGrades')->setActionData(['semester' => '1'])
            ->callMountedAction()->assertActionHalted('moveLegacyGrades');

        $this->assertDatabaseCount('nilais', 2);
        $this->assertSame(2, DB::table('nilais')->whereNull('semester')->count());
    }

    public function test_move_requires_valid_semester_and_authorized_current_class(): void
    {
        $this->insertLegacyGrade('001', 1, 1, 70);
        $page = $this->gradePage()->set('selectedSemester', 'unknown')->call('loadClass')
            ->mountAction('moveLegacyGrades')
            ->setActionData(['semester' => '9'])
            ->callMountedAction()->assertHasActionErrors(['semester'])
            ->unmountAction()
            ->set('selectedClass', '2:2')
            ->mountAction('moveLegacyGrades')->setActionData(['semester' => '1'])
            ->callMountedAction()->assertHasErrors(['selectedClass']);

        $this->assertDatabaseHas('nilais', ['nim' => '001', 'semester' => null]);
    }

    private function insertLegacyGrade(string $nim, int $class, int $course, int $value): void
    {
        DB::table('nilais')->insert([
            'nim' => $nim, 'id_kelas' => $class, 'id_matkul' => $course, 'semester' => null,
            'nilai_modul' => $value, 'nilai_tugas' => $value, 'nilai_uts' => $value, 'nilai_uas' => $value,
            'nilai_akhir' => $value, 'grade' => 'C', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function score(float $value): array
    {
        return ['modul' => $value, 'tugas' => $value, 'uts' => $value, 'uas' => $value];
    }

    private function gradePage(): Testable
    {
        return Livewire::test(ListNilais::class)->set('selectedSemester', '1')->call('loadClass');
    }
}
