<?php

namespace Tests\Feature;

use App\Filament\Resources\ModulResource;
use App\Filament\Resources\ModulResource\Pages\CreateModul;
use App\Filament\Resources\ModulResource\Pages\EditModul;
use App\Filament\Resources\ModulResource\Pages\ListModuls;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Modul;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ModulPanelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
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
            $table->string('nidn_dosen');
        });
        Schema::create('moduls', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_modul');
            $table->text('isi_pengumuman')->nullable();
            $table->string('file_modul')->nullable();
            $table->date('tanggal');
            $table->string('nidn_dosen')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_matkul')->nullable();
            $table->timestamps();
        });
        DB::table('dosens')->insert([['nidn' => '123', 'nama_dosen' => 'Dosen A'], ['nidn' => '999', 'nama_dosen' => 'Dosen B']]);
        DB::table('kelas')->insert([['id' => 1, 'nama_kelas' => 'Reguler A'], ['id' => 2, 'nama_kelas' => 'Reguler B']]);
        DB::table('mata_kuliahs')->insert([['id' => 1, 'nama_matkul' => 'Basis Data'], ['id' => 2, 'nama_matkul' => 'Pemrograman']]);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Andi', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_kelas' => 2],
            ['nim' => '003', 'nama_lengkap' => 'Citra', 'id_kelas' => null],
        ]);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Reguler A', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 2, 'nama_kelas' => 'Reguler A', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Reguler A', 'nidn_dosen' => '123'],
            ['id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Reguler B', 'nidn_dosen' => '999'],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
    }

    public function test_module_navigation_label_matches_the_current_panel(): void
    {
        $this->assertSame('Modul', ModulResource::getNavigationItems()[0]->getLabel());

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->assertSame('Modul Praktikum', ModulResource::getNavigationItems()[0]->getLabel());
    }

    public function test_instructor_creates_module_with_private_file_for_assigned_class(): void
    {
        Livewire::test(CreateModul::class)->fillForm([
            'nama_modul' => 'Basis Data', 'kelas_mata_kuliah' => '1:2', 'isi_pengumuman' => 'Pelajari bab satu',
            'tanggal' => '2026-12-28', 'file_modul' => UploadedFile::fake()->create('modul.pdf', 100, 'application/pdf'),
        ])->call('create')->assertHasNoFormErrors();
        $module = Modul::query()->sole();
        $this->assertSame('123', $module->nidn_dosen);
        $this->assertSame(1, (int) $module->id_kelas);
        $this->assertSame(2, (int) $module->id_matkul);
        $this->assertStringStartsWith('modul/313233/', $module->file_modul);
        Storage::disk('local')->assertExists($module->file_modul);
        $this->assertDatabaseHas('moduls', ['nama_modul' => 'Basis Data', 'isi_pengumuman' => 'Pelajari bab satu', 'tanggal' => '2026-12-28']);
    }

    public function test_instructor_cannot_target_unassigned_class_or_manage_others(): void
    {
        $other = $this->insertModule('Modul lain', '999', 2);
        $legacy = $this->insertModule('Modul lama', null, null);
        Livewire::test(CreateModul::class)->fillForm([
            'nama_modul' => 'Tidak sah', 'kelas_mata_kuliah' => '2:1', 'tanggal' => '2026-12-28',
        ])->call('create')->assertHasFormErrors(['kelas_mata_kuliah']);
        Livewire::test(ListModuls::class)->assertCanNotSeeTableRecords([$other, $legacy]);
        $this->get("/dosen/moduls/{$other->id}/edit")->assertNotFound();
        $this->assertFalse(ModulResource::canEdit($other));
        $this->assertFalse(ModulResource::canDelete($other));
    }

    public function test_student_sees_and_downloads_only_modules_for_own_class(): void
    {
        $own = $this->insertModule('Modul A', '123', 1, 'modul/313233/test.pdf');
        $own->update(['id_matkul' => 2]);
        $other = $this->insertModule('Modul B', '999', 2, 'modul/393939/other.pdf');
        $legacy = $this->insertModule('Modul lama', null, null);
        Storage::disk('local')->put($own->file_modul, 'file milik kelas A');
        Storage::disk('local')->put($other->file_modul, 'file milik kelas B');

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');
        Livewire::test(ListModuls::class)
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Temukan materi praktikum yang dibagikan untuk kelas Anda.</span>')
            ->assertCanSeeTableRecords([$own])->assertCanNotSeeTableRecords([$other, $legacy])->assertSee('Pemrograman')
            ->callTableAction('download', $own)->assertFileDownloaded('test.pdf');
        $this->assertFalse(ModulResource::canCreate());
        $this->assertFalse(ModulResource::canEdit($own));
        $this->get('/mahasiswa/moduls/create')->assertForbidden();
        $this->get("/mahasiswa/moduls/{$own->id}/edit")->assertForbidden();

        Livewire::test(ListModuls::class)->callTableAction('download', $other)->assertNoFileDownloaded();

        $this->actingAs(Mahasiswa::findOrFail('003'), 'mahasiswa');
        Livewire::test(ListModuls::class)->assertCanNotSeeTableRecords([$own, $other, $legacy]);
    }

    public function test_admin_cannot_access_module_pages(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');
        $this->assertFalse(ModulResource::shouldRegisterNavigation());
        $this->get('/admin/moduls')->assertForbidden();
        $this->get('/admin/moduls/create')->assertForbidden();
    }

    public function test_instructor_can_edit_own_module(): void
    {
        $module = $this->insertModule('Sebelum', '123', 1, 'modul/313233/test.pdf');
        Storage::disk('local')->put($module->file_modul, 'file lama');
        Livewire::test(EditModul::class, ['record' => $module->id])
            ->fillForm(['nama_modul' => 'Sesudah'])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('moduls', ['id' => $module->id, 'nama_modul' => 'Sesudah', 'file_modul' => $module->file_modul]);
        Storage::disk('local')->assertExists($module->file_modul);
    }

    public function test_invalid_upload_type_and_foreign_private_path_are_rejected(): void
    {
        Livewire::test(CreateModul::class)->fillForm([
            'nama_modul' => 'Modul', 'kelas_mata_kuliah' => '1:1', 'tanggal' => '2026-12-28',
            'file_modul' => UploadedFile::fake()->create('file.txt', 10, 'text/plain'),
        ])->call('create')->assertHasFormErrors(['file_modul']);

        Storage::disk('local')->put('modul/393939/secret.pdf', 'secret');
        Livewire::test(CreateModul::class)->fillForm([
            'nama_modul' => 'Modul', 'kelas_mata_kuliah' => '1:1', 'tanggal' => '2026-12-28',
        ])->set('data.file_modul', ['file' => 'modul/393939/secret.pdf'])
            ->call('create')->assertHasFormErrors(['file_modul']);
        $this->assertDatabaseCount('moduls', 0);
    }

    public function test_dropdown_distinguishes_courses_and_deduplicates_schedules(): void
    {
        Livewire::test(CreateModul::class)
            ->assertFormFieldExists('kelas_mata_kuliah', fn (Select $field): bool => $field->getOptions() === [
                '1:1' => 'Reguler A - Basis Data',
                '1:2' => 'Reguler A - Pemrograman',
            ]);
    }

    public function test_module_list_shows_responsive_cards_and_empty_state_for_both_panels(): void
    {
        Livewire::test(ListModuls::class)
            ->assertSee('Daftar Modul')
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Kelola dan bagikan materi praktikum kepada mahasiswa.</span>')
            ->assertSee('Belum ada modul')
            ->assertSee('Tambahkan modul untuk membagikan materi kepada mahasiswa.');

        $module = $this->insertModule('Materi Praktikum', '123', 1);
        $module->update(['id_matkul' => 1, 'isi_pengumuman' => 'Baca materi sebelum praktikum.']);
        Livewire::test(ListModuls::class)
            ->assertSee('Materi Praktikum')->assertSee('Basis Data')->assertSee('Reguler A')
            ->assertSee('Baca materi sebelum praktikum.')->assertSee('Tanpa file')
            ->searchTable('tidak ditemukan')->assertDontSee('Materi Praktikum');

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');
        Livewire::test(ListModuls::class)
            ->assertSee('Modul Praktikum')->assertSee('Materi Praktikum')
            ->assertDontSee('Tambah Modul');
    }

    public function test_module_form_displays_clear_sections_on_create_and_edit(): void
    {
        Livewire::test(CreateModul::class)
            ->assertSee('Create Modul')
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Bagikan materi praktikum kepada mahasiswa di kelas yang Anda ampu.</span>')
            ->assertSee('Informasi Modul')
            ->assertSee('Materi dan Pengumuman')
            ->assertSee('Create')
            ->assertSee('Create & create another')
            ->assertSee('Cancel')
            ->assertDontSee('Simpan Modul');

        $module = $this->insertModule('Modul lama kelas', '123', 1);
        Livewire::test(EditModul::class, ['record' => $module->id])
            ->assertSee('Edit Modul')
            ->assertSee('Informasi Modul')
            ->assertSee('Materi dan Pengumuman')
            ->assertSee('Save changes')
            ->assertSee('Cancel')
            ->assertDontSee('Simpan Perubahan');
    }

    public function test_existing_module_without_course_can_be_edited_and_assigned(): void
    {
        $module = $this->insertModule('Modul lama kelas', '123', 1);
        Livewire::test(EditModul::class, ['record' => $module->id])
            ->assertFormSet(['kelas_mata_kuliah' => 'legacy'])
            ->fillForm(['nama_modul' => 'Tetap lama'])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('moduls', ['id' => $module->id, 'id_kelas' => 1, 'id_matkul' => null]);
        Livewire::test(EditModul::class, ['record' => $module->id])
            ->fillForm(['kelas_mata_kuliah' => '1:2'])->call('save')->assertHasNoFormErrors();
        $this->assertDatabaseHas('moduls', ['id' => $module->id, 'id_kelas' => 1, 'id_matkul' => 2]);
    }

    public function test_lecturer_cannot_reassign_module_to_another_lecturers_schedule(): void
    {
        $module = $this->insertModule('Modul', '123', 1);
        Livewire::test(EditModul::class, ['record' => $module->id])
            ->fillForm(['kelas_mata_kuliah' => '2:1'])
            ->call('save')->assertHasFormErrors(['kelas_mata_kuliah']);
        $this->assertDatabaseHas('moduls', ['id' => $module->id, 'id_kelas' => 1, 'id_matkul' => null]);
    }

    public function test_lecturer_card_shows_program_and_distinct_own_schedule_names(): void
    {
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->where('id', 1)->update(['id_prodi' => 1]);
        DB::table('jadwal_labs')->where('id_kelas', 1)->update(['nama_kelas' => '2026-IF-A2']);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A3', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Reguler A', 'nidn_dosen' => '123'],
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => 'Jadwal Dosen Lain', 'nidn_dosen' => '999'],
            ['id_kelas' => 1, 'id_matkul' => 2, 'nama_kelas' => 'Jadwal Matkul Lain', 'nidn_dosen' => '123'],
        ]);
        $module = $this->insertModule('Materi', '123', 1);
        $module->update(['id_matkul' => 1]);

        Livewire::test(ListModuls::class)
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2, 2026-IF-A3')
            ->assertDontSee('Jadwal Dosen Lain')
            ->assertDontSee('Jadwal Matkul Lain')
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika · 2026-IF-A2, 2026-IF-A3', $module);

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');
        Livewire::test(ListModuls::class)
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika · 2026-IF-A2, 2026-IF-A3', $module)
            ->assertDontSee('Jadwal Dosen Lain')
            ->assertDontSee('Jadwal Matkul Lain');
    }

    public function test_student_cards_use_each_module_instructors_schedule_and_handle_missing_schedules(): void
    {
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->where('id', 1)->update(['id_prodi' => 1]);
        DB::table('jadwal_labs')->where('id_kelas', 1)->where('id_matkul', 1)->update(['nama_kelas' => '2026-IF-A2']);
        DB::table('jadwal_labs')->insert([
            ['id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-B1', 'nidn_dosen' => '999'],
            ['id_kelas' => 1, 'id_matkul' => 2, 'nama_kelas' => 'Jadwal Matkul Lain', 'nidn_dosen' => '999'],
        ]);
        $first = $this->insertModule('Dosen A', '123', 1);
        $first->update(['id_matkul' => 1]);
        $second = $this->insertModule('Dosen B', '999', 1);
        $second->update(['id_matkul' => 1]);
        $legacy = $this->insertModule('Tanpa matkul', '123', 1);
        $missing = $this->insertModule('Tanpa jadwal', '999', 1);
        $missing->update(['id_matkul' => 3]);
        $otherClass = $this->insertModule('Kelas lain', '999', 2);

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');
        Livewire::test(ListModuls::class)
            ->assertCanSeeTableRecords([$first, $second, $legacy, $missing])
            ->assertCanNotSeeTableRecords([$otherClass])
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika · 2026-IF-A2', $first)
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika · 2026-IF-B1', $second)
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika', $legacy)
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika', $missing)
            ->assertDontSee('Jadwal Matkul Lain');
    }

    public function test_student_card_labels_do_not_query_per_module(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(ListModuls::class);

            return count(DB::getQueryLog());
        };
        $this->insertModule('Pertama', '123', 1);
        $single = $countQueries();
        $this->insertModule('Kedua', '123', 1);
        $this->insertModule('Ketiga', '999', 1);

        $this->assertSame($single, $countQueries());
    }

    public function test_lecturer_card_handles_legacy_module_and_missing_schedule(): void
    {
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->where('id', 1)->update(['id_prodi' => 1]);
        $legacy = $this->insertModule('Tanpa matkul', '123', 1);
        $unscheduled = $this->insertModule('Tanpa jadwal', '123', 2);
        $unscheduled->update(['id_matkul' => 2]);

        Livewire::test(ListModuls::class)
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler A · Teknik Informatika', $legacy)
            ->assertTableColumnStateSet('kelas.nama_kelas', 'Reguler B', $unscheduled);
    }

    public function test_lecturer_card_class_labels_do_not_query_per_module(): void
    {
        $countQueries = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(ListModuls::class);

            return count(DB::getQueryLog());
        };
        $this->insertModule('Pertama', '123', 1);
        $single = $countQueries();
        $this->insertModule('Kedua', '123', 1);
        $this->insertModule('Ketiga', '123', 2);

        $this->assertSame($single, $countQueries());
    }

    private function insertModule(string $name, ?string $owner, ?int $class, ?string $path = null): Modul
    {
        return Modul::query()->create([
            'nama_modul' => $name, 'nidn_dosen' => $owner, 'id_kelas' => $class,
            'file_modul' => $path, 'tanggal' => '2026-12-28',
        ]);
    }
}
