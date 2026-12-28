<?php

namespace Tests\Feature;

use App\Filament\DosenGlobalSearchProvider;
use App\Models\Dosen;
use Filament\Facades\Filament;
use Filament\Livewire\GlobalSearch;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DosenGlobalSearchTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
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
        Schema::create('ruangans', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_ruangan');
        });
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->unsignedBigInteger('id_ruangan');
            $table->string('nidn_dosen');
            $table->string('nama_kelas');
            $table->string('hari');
            $table->time('jam_mulai');
        });
        Schema::create('pertemuans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_jadwal');
            $table->integer('pertemuan_ke');
            $table->date('tanggal');
        });
        Schema::create('moduls', function (Blueprint $table): void {
            $table->id();
            $table->string('nidn_dosen');
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->string('nama_modul');
            $table->text('isi_pengumuman')->nullable();
        });
        Schema::create('tugas', function (Blueprint $table): void {
            $table->id();
            $table->string('nidn_dosen');
            $table->string('judul_tugas');
            $table->text('deskripsi')->nullable();
            $table->dateTime('deadline')->nullable();
        });
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_prodi')->nullable()->default(1);
        });
        Schema::create('absensis', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_pertemuan');
            $table->string('nim');
            $table->string('status_kehadiran');
        });
        Schema::create('nilais', function (Blueprint $table): void {
            $table->id();
            $table->string('nim');
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->integer('semester')->nullable();
            $table->string('grade')->nullable();
        });

        DB::table('dosens')->insert([['nidn' => '123', 'nama_dosen' => 'Dosen'], ['nidn' => '999', 'nama_dosen' => 'Lain']]);
        DB::table('kelas')->insert([['id' => 1, 'nama_kelas' => 'Kelas Pencarian'], ['id' => 2, 'nama_kelas' => 'Kelas Rahasia']]);
        DB::table('mata_kuliahs')->insert([['id' => 1, 'nama_matkul' => 'Pencarian Data'], ['id' => 2, 'nama_matkul' => 'Rahasia']]);
        DB::table('ruangans')->insert(['id' => 1, 'nama_ruangan' => 'Lab']);
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'nidn_dosen' => '123', 'nama_kelas' => 'Kelas Pencarian', 'hari' => 'Senin', 'jam_mulai' => '08:00'],
            ['id' => 2, 'id_kelas' => 2, 'id_matkul' => 2, 'id_ruangan' => 1, 'nidn_dosen' => '999', 'nama_kelas' => 'Kelas Rahasia', 'hari' => 'Senin', 'jam_mulai' => '08:00'],
        ]);
        DB::table('pertemuans')->insert([
            ['id' => 1, 'id_jadwal' => 1, 'pertemuan_ke' => 1, 'tanggal' => '2026-12-28'],
            ['id' => 2, 'id_jadwal' => 2, 'pertemuan_ke' => 1, 'tanggal' => '2026-12-28'],
        ]);
        DB::table('moduls')->insert([
            ['id' => 1, 'nidn_dosen' => '123', 'id_kelas' => 1, 'nama_modul' => 'Pencarian Modul'],
            ['id' => 2, 'nidn_dosen' => '999', 'id_kelas' => 2, 'nama_modul' => 'Pencarian Modul Rahasia'],
        ]);
        DB::table('tugas')->insert([
            ['id' => 1, 'nidn_dosen' => '123', 'judul_tugas' => 'Pencarian Tugas'],
            ['id' => 2, 'nidn_dosen' => '999', 'judul_tugas' => 'Pencarian Tugas Rahasia'],
        ]);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Pencarian Andi', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Pencarian Rahasia', 'id_kelas' => 2],
        ]);
        DB::table('absensis')->insert([
            ['id_pertemuan' => 1, 'nim' => '001', 'status_kehadiran' => 'Hadir'],
            ['id_pertemuan' => 2, 'nim' => '002', 'status_kehadiran' => 'Hadir'],
        ]);
        DB::table('nilais')->insert([
            ['nim' => '001', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => 2, 'grade' => 'A'],
            ['nim' => '002', 'id_kelas' => 2, 'id_matkul' => 2, 'semester' => 2, 'grade' => 'A'],
        ]);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
    }

    public function test_results_cover_all_lecturer_data_without_other_lecturers_records(): void
    {
        $categories = app(DosenGlobalSearchProvider::class)->getResults('Pencarian')->getCategories();
        foreach (['Kelas', 'Jadwal Lab', 'Pertemuan', 'Modul', 'Tugas', 'Absensi', 'Nilai'] as $name) {
            $this->assertCount(1, $categories->get($name), $name);
            $this->assertStringNotContainsString('Rahasia', $categories->get($name)->first()->title);
        }
        $this->assertStringContainsString('selectedClass=1%3A1', $categories['Nilai']->first()->url);
        $this->assertStringContainsString('selectedSemester=2', $categories['Nilai']->first()->url);
        $this->assertStringContainsString('jadwalId=1', $categories['Absensi']->first()->url);
        $this->assertStringContainsString('/moduls/1/edit', $categories['Modul']->first()->url);

        Livewire::test(GlobalSearch::class)->set('search', 'Pencarian')->assertSee('Pencarian Andi')->assertDontSee('Pencarian Rahasia');
    }

    public function test_menu_search_and_empty_results(): void
    {
        $results = app(DosenGlobalSearchProvider::class)->getResults('biodata')->getCategories();
        $this->assertSame('Edit Biodata', $results['Menu']->first()->title);
        $this->assertStringContainsString('/dosen/profile', $results['Menu']->first()->url);
        $this->assertCount(0, app(DosenGlobalSearchProvider::class)->getResults('tidak-ada')->getCategories());
        $this->assertCount(0, app(DosenGlobalSearchProvider::class)->getResults('Rahasia')->getCategories());
        $this->assertCount(0, app(DosenGlobalSearchProvider::class)->getResults(' ')->getCategories());
    }

    public function test_attendance_and_grade_results_include_other_programs_in_assigned_class(): void
    {
        DB::table('mahasiswas')->insert(['nim' => '003', 'nama_lengkap' => 'Mahasiswa Prodi Lain', 'id_kelas' => 1, 'id_prodi' => 2]);
        DB::table('absensis')->insert(['id_pertemuan' => 1, 'nim' => '003', 'status_kehadiran' => 'Hadir']);
        DB::table('nilais')->insert(['nim' => '003', 'id_kelas' => 1, 'id_matkul' => 1, 'semester' => 2, 'grade' => 'A']);

        $provider = app(DosenGlobalSearchProvider::class);
        $categories = $provider->getResults('Mahasiswa Prodi Lain')->getCategories();
        $this->assertCount(1, $categories['Absensi']);
        $this->assertCount(1, $categories['Nilai']);
    }

    public function test_each_category_is_limited_and_requires_lecturer_authentication(): void
    {
        foreach (range(1, 6) as $number) {
            DB::table('tugas')->insert(['nidn_dosen' => '123', 'judul_tugas' => "Pencarian Tambahan {$number}"]);
        }

        $provider = app(DosenGlobalSearchProvider::class);
        $this->assertCount(5, $provider->getResults('Pencarian')->getCategories()['Tugas']);
        auth('dosen')->logout();
        $this->assertNull($provider->getResults('Pencarian'));
    }
}
