<?php

namespace Tests\Feature;

use App\Filament\Resources\PengumpulanTugasResource;
use App\Filament\Resources\TugasResource\Pages\ListTugas;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PengumpulanTugas;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TugasPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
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
        Schema::create('izin_pengumpulan_tugas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_tugas');
            $table->string('nim');
            $table->timestamps();
            $table->unique(['id_tugas', 'nim']);
        });

        DB::table('dosens')->insert(['nidn' => '123', 'nama_dosen' => 'Dosen']);
        DB::table('kelas')->insert(['id' => 1, 'nama_kelas' => 'Kelas A']);
        DB::table('mata_kuliahs')->insert(['id' => 1, 'nama_matkul' => 'Basis Data']);
        DB::table('jadwal_labs')->insert([
            'id_kelas' => 1,
            'id_matkul' => 1,
            'nama_kelas' => 'Kelas A',
            'nidn_dosen' => '123',
        ]);
        DB::table('mahasiswas')->insert(['nim' => '456', 'nama_lengkap' => 'Mahasiswa', 'id_kelas' => 1]);
    }

    public function test_pengumpulan_tugas_is_not_registered_in_admin_panel(): void
    {
        $this->assertNotContains(PengumpulanTugasResource::class, Filament::getPanel('admin')->getResources());
        $this->assertFalse(Route::has('filament.admin.resources.pengumpulan-tugas.index'));
        $this->assertFalse(Route::has('filament.admin.resources.pengumpulan-tugas.create'));
        $this->assertFalse(Route::has('filament.admin.resources.pengumpulan-tugas.edit'));
    }

    public function test_dosen_stays_on_instructor_view_after_publishing(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');

        Livewire::test(ListTugas::class)
            ->assertSee('Input Tugas')
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Terbitkan tugas laporan modul dan pantau pengumpulannya</span>')
            ->set('judulTugas', 'Laporan Modul 5')
            ->set('kelasMataKuliah', '1:1')
            ->set('deadlineTugas', now()->addDay()->toDateString())
            ->call('publishTask')
            ->assertHasNoErrors()
            ->assertSee('Input Tugas')
            ->assertSee('Daftar Tugas')
            ->assertSee('Laporan Modul 5')
            ->assertDontSee('Belum Dikumpul');

        $this->assertDatabaseHas('tugas', [
            'judul_tugas' => 'Laporan Modul 5',
            'id_kelas' => 1,
            'nidn_dosen' => '123',
        ]);
    }

    public function test_view_is_selected_for_current_panel_without_mount(): void
    {
        $page = new ListTugas;

        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->assertSame('filament.resources.tugas-resource.pages.list-tugas-dosen', $page->getView());

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::query()->findOrFail('456'), 'mahasiswa');
        $this->assertSame('filament.resources.tugas-resource.pages.list-tugas', $page->getView());

        Livewire::test(ListTugas::class)
            ->assertSee('Belum Dikumpul')
            ->call('setFilter', 'pending')
            ->assertSee('Belum Dikumpul')
            ->assertDontSee('Input Tugas');
    }

    public function test_dosen_task_class_labels_include_program_and_distinct_assigned_schedule_names(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->where('id', 1)->update(['nama_kelas' => 'Reguler A', 'id_prodi' => 1]);
        DB::table('jadwal_labs')->where('nidn_dosen', '123')->update(['nama_kelas' => '2026-IF-A2']);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A3', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Kelas Dosen Lain', 'nidn_dosen' => 'other'],
        ]);
        $taskId = $this->createTask('123');
        $label = 'Basis Data · Reguler A · Teknik Informatika · 2026-IF-A2, 2026-IF-A3';

        $page = Livewire::test(ListTugas::class)
            ->assertSeeHtml('<option value="1:1">'.$label.'</option>')
            ->assertDontSee('Kelas Dosen Lain')
            ->assertSee('Laporan');
        $this->assertSame(2, substr_count($page->html(), $label));

        $page->call('editTask', $taskId)
            ->assertSee($label)
            ->set('editJudulTugas', 'Laporan Baru')
            ->call('updateTask')->assertHasNoErrors();

        $this->assertDatabaseHas('tugas', ['id' => $taskId, 'judul_tugas' => 'Laporan Baru', 'id_kelas' => 1, 'id_matkul' => 1]);
    }

    public function test_task_without_current_schedule_keeps_class_and_program_visible(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->where('id', 1)->update(['nama_kelas' => 'Reguler A', 'id_prodi' => 1]);
        $taskId = $this->createTask('123');
        DB::table('jadwal_labs')->delete();

        Livewire::test(ListTugas::class)
            ->assertSee('Basis Data · Reguler A · Teknik Informatika')
            ->call('editTask', $taskId)
            ->assertSeeHtml('<option value="1:1">Basis Data · Reguler A · Teknik Informatika</option>');
    }

    public function test_dosen_can_edit_task_and_recalculate_submission_status(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        $taskId = $this->createTask('123');
        $this->createSubmission($taskId);

        Livewire::test(ListTugas::class)
            ->call('editTask', $taskId)
            ->assertSee('Edit Tugas')
            ->assertSee('Save changes')
            ->assertSee('Cancel')
            ->assertSeeHtml('wire:click.self="cancelEditTask"')
            ->set('editJudulTugas', 'Judul Diperbarui')
            ->set('editDeadlineTugas', now()->addDays(3)->toDateString())
            ->call('updateTask')
            ->assertHasNoErrors()
            ->assertSee('Judul Diperbarui')
            ->assertSet('editingTaskId', null);

        $this->assertDatabaseHas('tugas', ['id' => $taskId, 'judul_tugas' => 'Judul Diperbarui']);
        $this->assertDatabaseHas('pengumpulan_tugas', ['id_tugas' => $taskId, 'status_pengumpulan' => 'Tepat Waktu']);
    }

    public function test_class_cannot_be_changed_after_submission(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        DB::table('kelas')->insert(['id' => 2, 'nama_kelas' => 'Kelas B']);
        DB::table('jadwal_labs')->insert(['id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => '123']);
        $taskId = $this->createTask('123');
        $this->createSubmission($taskId);

        Livewire::test(ListTugas::class)
            ->call('editTask', $taskId)
            ->set('editKelasMataKuliah', '2:1')
            ->call('updateTask')
            ->assertHasErrors(['editKelasMataKuliah']);

        $this->assertDatabaseHas('tugas', ['id' => $taskId, 'id_kelas' => 1]);
    }

    public function test_class_can_be_changed_to_an_assigned_schedule_before_submission(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        DB::table('kelas')->insert(['id' => 2, 'nama_kelas' => 'Kelas B']);
        DB::table('jadwal_labs')->insert(['id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => '123']);
        $taskId = $this->createTask('123');
        $deadline = DB::table('tugas')->where('id', $taskId)->value('deadline');

        Livewire::test(ListTugas::class)
            ->call('editTask', $taskId)
            ->set('editKelasMataKuliah', '2:1')
            ->call('updateTask')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tugas', ['id' => $taskId, 'id_kelas' => 2, 'deadline' => $deadline]);
    }

    public function test_changing_class_clears_previous_students_permissions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        DB::table('kelas')->insert(['id' => 2, 'nama_kelas' => 'Kelas B']);
        DB::table('jadwal_labs')->insert(['id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => '123']);
        $taskId = $this->createTask('123');
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => $taskId, 'nim' => '456']);
        Livewire::test(ListTugas::class)
            ->call('editTask', $taskId)
            ->set('editKelasMataKuliah', '2:1')
            ->call('updateTask')->assertHasNoErrors();
        $this->assertDatabaseHas('tugas', ['id' => $taskId, 'id_kelas' => 2]);
        $this->assertDatabaseMissing('izin_pengumpulan_tugas', ['id_tugas' => $taskId, 'nim' => '456']);
    }

    public function test_class_cannot_be_changed_to_another_dosens_schedule(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        DB::table('kelas')->insert(['id' => 2, 'nama_kelas' => 'Kelas B']);
        DB::table('jadwal_labs')->insert(['id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Kelas B', 'nidn_dosen' => 'other']);
        $taskId = $this->createTask('123');

        Livewire::test(ListTugas::class)
            ->call('editTask', $taskId)
            ->set('editKelasMataKuliah', '2:1')
            ->call('updateTask')
            ->assertHasErrors(['editKelasMataKuliah']);

        $this->assertDatabaseHas('tugas', ['id' => $taskId, 'id_kelas' => 1]);
    }

    public function test_dosen_can_view_download_and_delete_submissions_with_task(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        Storage::fake('local');
        Storage::disk('local')->put('pengumpulan-tugas/456/laporan.pdf', 'isi tugas');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);

        $component = Livewire::test(ListTugas::class)
            ->call('showSubmissions', $taskId)
            ->assertSee('Pengumpulan: Laporan')
            ->assertSeeHtml('wire:click.self="closeSubmissions"')
            ->assertSeeHtml('aria-label="Tutup pengumpulan"')
            ->assertSee('Mahasiswa')
            ->assertSee('456')
            ->assertSee('Terlambat')
            ->call('downloadDosenSubmission', $submissionId)
            ->assertFileDownloaded('laporan.pdf');

        $component->call('closeSubmissions')
            ->mountAction('confirmDeleteTask', ['taskId' => $taskId])
            ->assertActionMounted('confirmDeleteTask')
            ->assertSee('Delete Tugas')
            ->assertSee('Deleting this task will also delete all student submissions and files. This action cannot be undone.')
            ->callMountedAction()
            ->assertSee('Belum ada tugas yang diterbitkan.');

        $this->assertDatabaseMissing('tugas', ['id' => $taskId]);
        $this->assertDatabaseMissing('pengumpulan_tugas', ['id' => $submissionId]);
        Storage::disk('local')->assertMissing('pengumpulan-tugas/456/laporan.pdf');
    }

    public function test_dosen_cannot_manage_or_download_another_dosens_task(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        $otherTaskId = $this->createTask('other');
        $submissionId = $this->createSubmission($otherTaskId);

        foreach (['editTask', 'showSubmissions'] as $action) {
            Livewire::test(ListTugas::class)->call($action, $otherTaskId)->assertNotFound();
        }

        Livewire::test(ListTugas::class)
            ->mountAction('confirmDeleteTask', ['taskId' => $otherTaskId])
            ->call('callMountedAction')
            ->assertNotFound();

        $ownTaskId = $this->createTask('123');
        Livewire::test(ListTugas::class)
            ->call('showSubmissions', $ownTaskId)
            ->call('downloadDosenSubmission', $submissionId)
            ->assertNotFound();

        $this->assertDatabaseHas('tugas', ['id' => $otherTaskId]);
        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submissionId]);
    }

    public function test_cancelling_delete_action_preserves_task_and_submissions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);

        Livewire::test(ListTugas::class)
            ->mountAction('confirmDeleteTask', ['taskId' => $taskId])
            ->assertActionMounted('confirmDeleteTask')
            ->unmountAction()
            ->assertActionNotMounted('confirmDeleteTask');

        $this->assertDatabaseHas('tugas', ['id' => $taskId]);
        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submissionId]);
    }

    public function test_student_can_upload_replace_view_and_delete_before_deadline(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');

        Livewire::test(ListTugas::class)
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Pilih filter untuk melihat tugas yang belum atau sudah dikumpul</span>')
            ->call('openSubmissionForm', $taskId)
            ->assertSee('Cancel')->assertSee('Submit')
            ->assertSeeHtml('wire:click.self="closeSubmissionForm"')
            ->assertSeeHtml('aria-label="Close submission form"')
            ->assertSeeHtml('fi-fo-file-upload')
            ->set('submissionData.file', [UploadedFile::fake()->create('awal.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertHasNoErrors();
        $submission = PengumpulanTugas::query()->where('id_tugas', $taskId)->firstOrFail();
        $original = $submission->file_tugas;
        Storage::disk('local')->assertExists($original);

        Livewire::test(ListTugas::class)
            ->assertSee('Lihat Pengumpulan')->assertSee('Edit')
            ->assertSee('Delete')
            ->call('showSubmission', $submission->id)
            ->assertSee('Hasil Pengumpulan')
            ->assertSeeHtml('wire:click.self="closeSubmission"')
            ->assertSeeHtml('aria-label="Close submission preview"')
            ->assertSeeHtml('title="Pratinjau pengumpulan PDF"')
            ->call('downloadSubmission', $submission->id)->assertFileDownloaded()
            ->call('closeSubmission')
            ->call('editSubmission', $taskId)
            ->assertSee('Cancel')->assertSee('Save changes')
            ->assertSeeHtml('wire:click.self="closeSubmissionForm"')
            ->assertSeeHtml('aria-label="Close submission form"')
            ->assertSeeHtml('fi-fo-file-upload')
            ->set('submissionData.file', [UploadedFile::fake()->create('baru.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertHasNoErrors();
        $submission->refresh();
        $this->assertNotSame($original, $submission->file_tugas);
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($submission->file_tugas);
        $this->assertSame('Tepat Waktu', $submission->status_pengumpulan);

        Livewire::test(ListTugas::class)
            ->mountAction('confirmDeleteSubmission', ['submissionId' => $submission->id])
            ->assertSee('Delete Tugas')
            ->assertSee('The submitted file will also be deleted. This action cannot be undone.')
            ->assertSee('Cancel')
            ->callMountedAction()->assertHasNoErrors();
        $this->assertDatabaseMissing('pengumpulan_tugas', ['id' => $submission->id]);
        Storage::disk('local')->assertMissing($submission->file_tugas);
    }

    public function test_student_cannot_access_submission_after_deadline_without_permission(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        DB::table('tugas')->where('id', $taskId)->update(['deadline' => now()->subSecond()]);
        Storage::disk('local')->put('pengumpulan-tugas/456/laporan.pdf', 'data');

        Livewire::test(ListTugas::class)->assertSee('Tenggat berakhir')->assertDontSee('Lihat Pengumpulan');
        Livewire::test(ListTugas::class)->call('openSubmissionForm', $taskId)->assertForbidden();
        Livewire::test(ListTugas::class)->call('editSubmission', $taskId)->assertForbidden();
        Livewire::test(ListTugas::class)->call('downloadSubmission', $submissionId)->assertForbidden();
        Livewire::test(ListTugas::class)->call('showSubmission', $submissionId)->assertForbidden();
        Livewire::test(ListTugas::class)
            ->set('selectedTaskId', $taskId)->set('editingSubmission', true)
            ->set('submissionData.file', [UploadedFile::fake()->create('baru.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertForbidden();
        Livewire::test(ListTugas::class)
            ->mountAction('confirmDeleteSubmission', ['submissionId' => $submissionId])
            ->call('callMountedAction')->assertForbidden();
        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submissionId]);
        Storage::disk('local')->assertExists('pengumpulan-tugas/456/laporan.pdf');
    }

    public function test_filament_submission_upload_validates_file_and_resets_when_closed(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');

        $page = Livewire::test(ListTugas::class)
            ->call('openSubmissionForm', $taskId)
            ->call('submitTask')->assertHasErrors(['submissionData.file' => 'required'])
            ->set('submissionData.file', [UploadedFile::fake()->create('gambar.png', 20, 'image/png')])
            ->call('submitTask')->assertHasErrors(['submissionData.file' => 'mimes'])
            ->set('submissionData.file', [UploadedFile::fake()->create('besar.pdf', 10241, 'application/pdf')])
            ->call('submitTask')->assertHasErrors(['submissionData.file']);

        $page->call('closeSubmissionForm')->assertSet('selectedTaskId', null)
            ->call('openSubmissionForm', $taskId)
            ->call('submitTask')->assertHasErrors(['submissionData.file' => 'required']);
        $this->assertDatabaseCount('pengumpulan_tugas', 0);
    }

    public function test_edit_displays_existing_file_and_saving_without_replacement_keeps_submission_unchanged(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        $path = 'pengumpulan-tugas/456/laporan.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');
        $before = PengumpulanTugas::findOrFail($submissionId);

        $page = Livewire::test(ListTugas::class)->call('editSubmission', $taskId);
        $this->assertSame([$path], array_values($page->get('submissionData.file')));
        $files = $page->instance()->getFormUploadedFiles('submissionData.file');
        $this->assertSame('laporan.pdf', array_values($files)[0]['name']);
        $this->assertNull(array_values($files)[0]['url']);

        $page->call('submitTask')->assertHasNoErrors()->assertSet('selectedTaskId', null);
        $after = PengumpulanTugas::findOrFail($submissionId);
        $this->assertSame($path, $after->file_tugas);
        $this->assertSame($before->tanggal_kumpul->toDateTimeString(), $after->tanggal_kumpul->toDateTimeString());
        $this->assertSame($before->status_pengumpulan, $after->status_pengumpulan);
        Storage::disk('local')->assertExists($path);
    }

    public function test_edit_cannot_retain_another_file_or_save_a_removed_file(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        $path = 'pengumpulan-tugas/456/laporan.pdf';
        Storage::disk('local')->put($path, 'old');
        Storage::disk('local')->put('pengumpulan-tugas/other/file.pdf', 'other');

        Livewire::test(ListTugas::class)->call('editSubmission', $taskId)
            ->set('submissionData.file', ['pengumpulan-tugas/other/file.pdf'])
            ->call('submitTask')->assertHasErrors(['submissionData.file']);

        Livewire::test(ListTugas::class)->call('editSubmission', $taskId)
            ->set('submissionData.file', [])
            ->call('submitTask')->assertHasErrors(['submissionData.file' => 'required']);

        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submissionId, 'file_tugas' => $path]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_existing_file_cannot_be_kept_when_late_permission_is_revoked(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        $path = 'pengumpulan-tugas/456/laporan.pdf';
        Storage::disk('local')->put($path, 'old');
        DB::table('tugas')->where('id', $taskId)->update(['deadline' => now()->subDay()]);
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => $taskId, 'nim' => '456']);
        $page = Livewire::test(ListTugas::class)->call('editSubmission', $taskId);

        DB::table('izin_pengumpulan_tugas')->where('id_tugas', $taskId)->delete();
        $page->call('submitTask')->assertForbidden();
        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submissionId, 'file_tugas' => $path]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_student_pdf_preview_checks_owner_class_deadline_and_permission(): void
    {
        Storage::fake('local');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        Storage::disk('local')->put('pengumpulan-tugas/456/laporan.pdf', "%PDF-1.4\n%%EOF");
        $url = route('mahasiswa.pengumpulan.preview', $submissionId);

        $this->get($url)->assertRedirect(route('login'));
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $this->get($url)->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');

        DB::table('mahasiswas')->insert(['nim' => '789', 'nama_lengkap' => 'Mahasiswa Lain', 'id_kelas' => 1]);
        $this->actingAs(Mahasiswa::findOrFail('789'), 'mahasiswa');
        $this->get($url)->assertNotFound();
        Livewire::test(ListTugas::class)->call('showSubmission', $submissionId)->assertNotFound();

        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        DB::table('tugas')->where('id', $taskId)->update(['id_kelas' => 2]);
        $this->get($url)->assertNotFound();
        DB::table('tugas')->where('id', $taskId)->update(['id_kelas' => 1, 'deadline' => now()->subSecond()]);
        $this->get($url)->assertForbidden();
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => $taskId, 'nim' => '456']);
        $this->get($url)->assertOk();
        DB::table('izin_pengumpulan_tugas')->where('id_tugas', $taskId)->delete();
        $this->get($url)->assertForbidden();
    }

    public function test_non_pdf_submission_offers_download_without_preview(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        DB::table('pengumpulan_tugas')->where('id', $submissionId)->update(['file_tugas' => 'pengumpulan-tugas/456/laporan.docx']);
        Storage::disk('local')->put('pengumpulan-tugas/456/laporan.docx', 'document');

        Livewire::test(ListTugas::class)
            ->call('showSubmission', $submissionId)
            ->assertSee('Pratinjau tersedia untuk PDF')
            ->assertDontSeeHtml('title="Pratinjau pengumpulan PDF"')
            ->call('downloadSubmission', $submissionId)->assertFileDownloaded('laporan.docx');
        $this->get(route('mahasiswa.pengumpulan.preview', $submissionId))->assertStatus(415);
        Storage::disk('local')->put('pengumpulan-tugas/456/laporan.pdf', 'not a pdf');
        DB::table('pengumpulan_tugas')->where('id', $submissionId)->update(['file_tugas' => 'pengumpulan-tugas/456/laporan.pdf']);
        $this->get(route('mahasiswa.pengumpulan.preview', $submissionId))->assertStatus(415);
        Storage::disk('local')->delete('pengumpulan-tugas/456/laporan.pdf');
        $this->get(route('mahasiswa.pengumpulan.preview', $submissionId))->assertNotFound();
    }

    public function test_permission_allows_late_upload_and_edits_until_revoked(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        DB::table('tugas')->where('id', $taskId)->update(['deadline' => now()->subDay()]);
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => $taskId, 'nim' => '456']);
        Livewire::test(ListTugas::class)
            ->call('openSubmissionForm', $taskId)
            ->set('submissionData.file', [UploadedFile::fake()->create('awal.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertHasNoErrors();
        $submission = PengumpulanTugas::query()->where('id_tugas', $taskId)->firstOrFail();
        $this->assertSame('Terlambat', $submission->status_pengumpulan);
        Livewire::test(ListTugas::class)
            ->call('downloadSubmission', $submission->id)->assertFileDownloaded()
            ->call('editSubmission', $taskId)
            ->set('submissionData.file', [UploadedFile::fake()->create('revisi.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertHasNoErrors();
        $submission->refresh();
        $this->assertSame('Terlambat', $submission->status_pengumpulan);
        $component = Livewire::test(ListTugas::class)->call('editSubmission', $taskId);
        DB::table('izin_pengumpulan_tugas')->where('id_tugas', $taskId)->delete();
        $component->set('submissionData.file', [UploadedFile::fake()->create('baru.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertForbidden();
        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submission->id, 'file_tugas' => $submission->file_tugas]);
    }

    public function test_permission_allows_late_delete_after_confirmation(): void
    {
        Storage::fake('local');
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        Storage::disk('local')->put('pengumpulan-tugas/456/laporan.pdf', 'data');
        DB::table('tugas')->where('id', $taskId)->update(['deadline' => now()->subDay()]);
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => $taskId, 'nim' => '456']);
        Livewire::test(ListTugas::class)
            ->mountAction('confirmDeleteSubmission', ['submissionId' => $submissionId])
            ->unmountAction();
        $this->assertDatabaseHas('pengumpulan_tugas', ['id' => $submissionId]);
        Livewire::test(ListTugas::class)
            ->mountAction('confirmDeleteSubmission', ['submissionId' => $submissionId])
            ->callMountedAction()->assertHasNoErrors();
        $this->assertDatabaseMissing('pengumpulan_tugas', ['id' => $submissionId]);
        Storage::disk('local')->assertMissing('pengumpulan-tugas/456/laporan.pdf');
    }

    public function test_lecturer_grant_and_revoke_changes_student_access(): void
    {
        Storage::fake('local');
        $taskId = $this->createTask('123');
        DB::table('tugas')->where('id', $taskId)->update(['deadline' => now()->subDay()]);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
        Livewire::test(ListTugas::class)
            ->call('showSubmissions', $taskId)
            ->callAction('grantSubmissionPermission', arguments: ['taskId' => $taskId, 'nim' => '456']);
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        Livewire::test(ListTugas::class)
            ->call('openSubmissionForm', $taskId)
            ->set('submissionData.file', [UploadedFile::fake()->create('laporan.pdf', 20, 'application/pdf')])
            ->call('submitTask')->assertHasNoErrors();
        $submission = PengumpulanTugas::query()->where('id_tugas', $taskId)->firstOrFail();
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
        Livewire::test(ListTugas::class)
            ->call('showSubmissions', $taskId)
            ->callAction('revokeSubmissionPermission', arguments: ['taskId' => $taskId, 'nim' => '456']);
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        Livewire::test(ListTugas::class)->call('downloadSubmission', $submission->id)->assertForbidden();
    }

    public function test_permission_is_specific_to_student_and_task(): void
    {
        Storage::fake('local');
        DB::table('mahasiswas')->insert(['nim' => '789', 'nama_lengkap' => 'Mahasiswa Lain', 'id_kelas' => 1]);
        $allowedTaskId = $this->createTask('123');
        $otherTaskId = $this->createTask('123');
        DB::table('tugas')->whereIn('id', [$allowedTaskId, $otherTaskId])->update(['deadline' => now()->subDay()]);
        $submissionId = $this->createSubmission($allowedTaskId);
        DB::table('izin_pengumpulan_tugas')->insert(['id_tugas' => $allowedTaskId, 'nim' => '456']);
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('789'), 'mahasiswa');
        Livewire::test(ListTugas::class)->call('openSubmissionForm', $allowedTaskId)->assertForbidden();
        Livewire::test(ListTugas::class)->call('downloadSubmission', $submissionId)->assertNotFound();
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        Livewire::test(ListTugas::class)->call('openSubmissionForm', $otherTaskId)->assertForbidden();
    }

    public function test_exact_deadline_is_still_open(): void
    {
        $deadline = now()->startOfSecond();
        $this->travelTo($deadline);
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        DB::table('tugas')->where('id', $taskId)->update(['deadline' => $deadline]);
        Livewire::test(ListTugas::class)->call('openSubmissionForm', $taskId)->assertHasNoErrors();
        $this->travel(1)->seconds();
        Livewire::test(ListTugas::class)->call('openSubmissionForm', $taskId)->assertForbidden();
    }

    public function test_dosen_panel_cannot_invoke_student_submission_actions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
        $this->actingAs(Mahasiswa::findOrFail('456'), 'mahasiswa');
        $taskId = $this->createTask('123');
        $submissionId = $this->createSubmission($taskId);
        Livewire::test(ListTugas::class)->call('openSubmissionForm', $taskId)->assertForbidden();
        Livewire::test(ListTugas::class)->call('editSubmission', $taskId)->assertForbidden();
        Livewire::test(ListTugas::class)->call('downloadSubmission', $submissionId)->assertForbidden();
    }

    private function createTask(string $nidn): int
    {
        return DB::table('tugas')->insertGetId([
            'id_kelas' => 1,
            'id_matkul' => 1,
            'nidn_dosen' => $nidn,
            'judul_tugas' => 'Laporan',
            'deadline' => now()->addDay()->endOfDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createSubmission(int $taskId): int
    {
        return DB::table('pengumpulan_tugas')->insertGetId([
            'id_tugas' => $taskId,
            'nim' => '456',
            'tanggal_kumpul' => now(),
            'file_tugas' => 'pengumpulan-tugas/456/laporan.pdf',
            'status_pengumpulan' => 'Terlambat',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
