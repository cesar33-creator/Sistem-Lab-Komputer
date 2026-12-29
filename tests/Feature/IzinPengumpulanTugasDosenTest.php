<?php

namespace Tests\Feature;

use App\Filament\Resources\TugasResource\Pages\Concerns\ManagesIzinPengumpulanTugas;
use App\Filament\Resources\TugasResource\Pages\ListTugas;
use App\Models\Dosen;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class PermissionTestPage extends ListTugas
{
    use ManagesIzinPengumpulanTugas;
}

class IzinPengumpulanTugasDosenTest extends TestCase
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
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_kelas')->nullable();
        });
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->string('nama_kelas');
            $table->string('nidn_dosen')->nullable();
        });
        Schema::create('tugas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_matkul');
            $table->string('nidn_dosen')->nullable();
            $table->string('judul_tugas');
            $table->text('deskripsi')->nullable();
            $table->dateTime('deadline');
            $table->timestamps();
        });
        Schema::create('pengumpulan_tugas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_tugas');
            $table->string('nim');
            $table->dateTime('tanggal_kumpul');
            $table->string('file_tugas');
            $table->string('status_pengumpulan');
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_28_090000_create_izin_pengumpulan_tugas_table.php'))->up();

        DB::table('dosens')->insert([
            ['nidn' => '1', 'nama_dosen' => 'Dosen'],
            ['nidn' => '2', 'nama_dosen' => 'Dosen lain'],
        ]);
        DB::table('kelas')->insert([['id' => 1, 'nama_kelas' => 'A'], ['id' => 2, 'nama_kelas' => 'B']]);
        DB::table('mata_kuliahs')->insert(['id' => 1, 'nama_matkul' => 'Praktikum']);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Belum Mengumpulkan', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Sudah Mengumpulkan', 'id_kelas' => 1],
            ['nim' => '003', 'nama_lengkap' => 'Kelas Lain', 'id_kelas' => 2],
        ]);
        DB::table('tugas')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'nidn_dosen' => '1', 'judul_tugas' => 'Tugas A', 'deadline' => now()->subDay()],
            ['id' => 2, 'id_kelas' => 1, 'id_matkul' => 1, 'nidn_dosen' => '2', 'judul_tugas' => 'Tugas lain', 'deadline' => now()->subDay()],
        ]);
        DB::table('pengumpulan_tugas')->insert([
            'id_tugas' => 1, 'nim' => '002', 'tanggal_kumpul' => now(), 'file_tugas' => 'a.pdf', 'status_pengumpulan' => 'Terlambat',
        ]);

        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('1'), 'dosen');
    }

    public function test_instructor_can_grant_and_revoke_for_students_with_or_without_submission(): void
    {
        $page = Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->assertSee('Belum Mengumpulkan')
            ->assertSee('Sudah Mengumpulkan')
            ->assertDontSee('Kelas Lain')
            ->callAction('grantSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '001'])
            ->callAction('grantSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '001'])
            ->callAction('grantSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '002']);

        $this->assertSame(2, DB::table('izin_pengumpulan_tugas')->count());
        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '001']);
        $page->callAction('revokeSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '001']);
        $this->assertDatabaseMissing('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '001']);
        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '002']);
    }

    public function test_permission_controls_follow_submission_and_preserve_permission_when_submission_is_removed(): void
    {
        $page = Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->assertSeeHtml('aria-label="Berikan izin Belum Mengumpulkan"')
            ->assertSeeHtml('aria-label="Berikan izin Sudah Mengumpulkan"');

        $this->assertSame(['001'], $page->instance()->permissionStudents->pluck('nim')->all());
        $this->assertSame(1, substr_count($page->html(), 'aria-label="Berikan izin Sudah Mengumpulkan"'));

        $page->callAction('grantSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '002'])
            ->assertSeeHtml('aria-label="Cabut izin Sudah Mengumpulkan"');
        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '002']);

        $page->callAction('revokeSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '002'])
            ->assertSeeHtml('aria-label="Berikan izin Sudah Mengumpulkan"')
            ->callAction('grantSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '002']);

        DB::table('pengumpulan_tugas')->where('id_tugas', 1)->where('nim', '002')->delete();
        $page->call('$refresh')->assertSeeHtml('aria-label="Cabut izin Sudah Mengumpulkan"');
        $this->assertEqualsCanonicalizing(['001', '002'], $page->instance()->permissionStudents->pluck('nim')->all());
        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '002']);

        $page->callAction('revokeSubmissionPermission', arguments: ['taskId' => 1, 'nim' => '002'])
            ->assertSeeHtml('aria-label="Berikan izin Sudah Mengumpulkan"');
        $this->assertDatabaseMissing('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '002']);
    }

    public function test_submission_from_a_student_in_another_class_has_no_permission_control(): void
    {
        DB::table('pengumpulan_tugas')->insert([
            'id_tugas' => 1, 'nim' => '003', 'tanggal_kumpul' => now(), 'file_tugas' => 'b.pdf', 'status_pengumpulan' => 'Terlambat',
        ]);

        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->assertSee('Kelas Lain')
            ->assertSeeHtml('aria-label="Unduh pengumpulan 003"')
            ->assertDontSeeHtml('aria-label="Berikan izin Kelas Lain"')
            ->assertDontSeeHtml('aria-label="Cabut izin Kelas Lain"');
    }

    public function test_instructor_cannot_grant_or_revoke_for_a_student_outside_the_class(): void
    {
        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->call('mountAction', 'grantSubmissionPermission', ['taskId' => 1, 'nim' => '003'])
            ->assertNotFound();
        $this->assertDatabaseCount('izin_pengumpulan_tugas', 0);

        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => 1, 'nim' => '003']);
        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->call('mountAction', 'revokeSubmissionPermission', ['taskId' => 1, 'nim' => '003'])
            ->call('callMountedAction')
            ->assertNotFound();
        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '003']);
    }

    public function test_instructor_cannot_manage_another_instructors_task(): void
    {
        Livewire::test(PermissionTestPage::class)
            ->set('viewingSubmissionsTaskId', 2)
            ->assertNotFound();

        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->call('mountAction', 'grantSubmissionPermission', ['taskId' => 2, 'nim' => '001'])
            ->assertNotFound();
        $this->assertDatabaseCount('izin_pengumpulan_tugas', 0);
    }

    public function test_cancelling_revoke_preserves_the_permission(): void
    {
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => 1, 'nim' => '001']);

        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->call('mountAction', 'revokeSubmissionPermission', ['taskId' => 1, 'nim' => '001'])
            ->call('unmountAction');

        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '001']);
    }

    public function test_legacy_task_without_class_does_not_expose_students_or_allow_permissions(): void
    {
        DB::table('tugas')->where('id', 1)->update(['id_kelas' => null]);

        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->assertSee('Izin tidak tersedia karena tugas ini belum memiliki kelas.')
            ->assertDontSee('Belum Mengumpulkan')
            ->assertDontSee('Kelas Lain')
            ->call('mountAction', 'grantSubmissionPermission', ['taskId' => 1, 'nim' => '001'])
            ->assertNotFound();

        $this->assertDatabaseCount('izin_pengumpulan_tugas', 0);
    }

    public function test_grant_and_revoke_require_current_class_membership(): void
    {
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => 1, 'nim' => '001']);
        DB::table('mahasiswas')->where('nim', '001')->update(['id_kelas' => 2]);

        Livewire::test(PermissionTestPage::class)
            ->call('showSubmissions', 1)
            ->assertDontSee('Belum Mengumpulkan')
            ->call('mountAction', 'revokeSubmissionPermission', ['taskId' => 1, 'nim' => '001'])
            ->call('callMountedAction')
            ->assertNotFound();

        $this->assertDatabaseHas('izin_pengumpulan_tugas', ['id_tugas' => 1, 'nim' => '001']);
    }

    public function test_database_enforces_unique_task_student_pair_and_cascades(): void
    {
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => 1, 'nim' => '001']);
        try {
            DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => 1, 'nim' => '001']);
            $this->fail('Duplicate permission was accepted.');
        } catch (QueryException $exception) {
            $this->assertSame(1, DB::table('izin_pengumpulan_tugas')->count());
        }

        DB::table('tugas')->where('id', 1)->delete();
        $this->assertDatabaseCount('izin_pengumpulan_tugas', 0);

        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => 2, 'nim' => '001']);
        DB::table('mahasiswas')->where('nim', '001')->delete();
        $this->assertDatabaseCount('izin_pengumpulan_tugas', 0);
    }
}
