<?php

namespace Tests\Feature;

use App\Filament\DosenDashboard;
use App\Models\Dosen;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DosenDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-28 09:00:00'));

        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
            $table->unsignedBigInteger('id_prodi')->nullable();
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
        Schema::create('ruangans', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_ruangan');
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
            $table->unsignedBigInteger('id_ruangan');
            $table->string('nama_kelas');
            $table->string('nidn_dosen');
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });
        Schema::create('pertemuans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_jadwal');
        });
        Schema::create('absensis', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_pertemuan');
            $table->string('nim');
            $table->string('status_kehadiran');
        });
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('dosens')->insert([
            ['nidn' => '123', 'nama_dosen' => 'Rina Kartika', 'id_prodi' => 1],
            ['nidn' => '999', 'nama_dosen' => 'Dosen Lain', 'id_prodi' => 1],
        ]);
        DB::table('kelas')->insert([['id' => 1, 'nama_kelas' => 'Reguler A', 'id_prodi' => 1], ['id' => 2, 'nama_kelas' => 'Reguler B', 'id_prodi' => null]]);
        DB::table('mata_kuliahs')->insert([['id' => 1, 'nama_matkul' => 'Basis Data'], ['id' => 2, 'nama_matkul' => 'Mata Kuliah Lain']]);
        DB::table('ruangans')->insert(['id' => 1, 'nama_ruangan' => 'Lab Komputer']);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Andi', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_kelas' => 1],
            ['nim' => '003', 'nama_lengkap' => 'Citra', 'id_kelas' => 1],
            ['nim' => '999', 'nama_lengkap' => 'Mahasiswa Lain', 'id_kelas' => 2],
        ]);
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123', 'hari' => 'Senin', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ['id' => 2, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123', 'hari' => 'Senin', 'jam_mulai' => '13:00:00', 'jam_selesai' => '15:00:00'],
            ['id' => 3, 'id_kelas' => 2, 'id_matkul' => 2, 'id_ruangan' => 1, 'nama_kelas' => 'Reguler B', 'nidn_dosen' => '999', 'hari' => 'Senin', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
        ]);
        DB::table('pertemuans')->insert([
            ['id' => 1, 'id_jadwal' => 1], ['id' => 2, 'id_jadwal' => 1],
            ['id' => 3, 'id_jadwal' => 1], ['id' => 4, 'id_jadwal' => 1],
            ['id' => 5, 'id_jadwal' => 3],
        ]);
        foreach (range(1, 4) as $meeting) {
            DB::table('absensis')->insert([
                ['id_pertemuan' => $meeting, 'nim' => '001', 'status_kehadiran' => $meeting <= 2 ? 'Hadir' : 'Sakit'],
                ['id_pertemuan' => $meeting, 'nim' => '002', 'status_kehadiran' => $meeting <= 3 ? 'Hadir' : 'Alpha'],
            ]);
        }
        DB::table('absensis')->insert(['id_pertemuan' => 5, 'nim' => '999', 'status_kehadiran' => 'Alpha']);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_shows_scoped_schedule_and_actual_attendance(): void
    {
        $page = Livewire::test(DosenDashboard::class)
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Ringkasan kelas, kehadiran, dan jadwal mengajar</span>')
            ->assertSee('Rina Kartika')->assertSee('Teknik Informatika')
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2')
            ->assertSee('Jadwal Mengajar Hari Ini')->assertSee('2 sesi')
            ->assertSee('Berlangsung')->assertSee('Berikutnya')->assertSee('13:00')
            ->assertSee('Andi')->assertSee('50%')
            ->assertDontSee('Budi')->assertDontSee('Citra')->assertDontSee('Mahasiswa Lain')
            ->assertDontSee('Mata Kuliah Lain')
            ->assertSee('Total Mahasiswa Diampu')
            ->assertSee('Mahasiswa dari seluruh kelas yang diampu')
            ->assertDontSee('Rata-rata Kehadiran Dosen');
        $data = $page->get('dashboardData');
        $this->assertSame(1, $data['classCount']);
        $this->assertSame(3, $data['studentCount']);
        $this->assertSame(1, $data['lowStudentCount']);
        $this->assertCount(1, $data['lowAttendance']);
        $this->get('/dosen')->assertOk()->assertSee('Rina Kartika');
    }

    public function test_dashboard_empty_states_without_schedule(): void
    {
        $this->actingAs(Dosen::findOrFail('999'), 'dosen');
        DB::table('jadwal_labs')->where('nidn_dosen', '999')->delete();
        $page = Livewire::test(DosenDashboard::class)->assertSee('Tidak ada jadwal mengajar hari ini.')
            ->assertSee('Belum ada mahasiswa dengan kehadiran tercatat di bawah 75%.');
        $this->assertSame(0, $page->get('dashboardData')['studentCount']);
    }

    public function test_student_total_counts_distinct_students_across_assigned_schedules_and_classes(): void
    {
        DB::table('jadwal_labs')->insert([
            ['id' => 4, 'id_kelas' => 1, 'id_matkul' => 2, 'id_ruangan' => 1, 'nama_kelas' => 'A', 'nidn_dosen' => '123', 'hari' => 'Selasa', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ['id' => 5, 'id_kelas' => 2, 'id_matkul' => 2, 'id_ruangan' => 1, 'nama_kelas' => 'B', 'nidn_dosen' => '123', 'hari' => 'Rabu', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
        ]);
        DB::table('mahasiswas')->insert(['nim' => '004', 'nama_lengkap' => 'Tanpa Kelas', 'id_kelas' => null]);

        $page = Livewire::test(DosenDashboard::class);
        $this->assertSame(4, $page->get('dashboardData')['studentCount']);

        $document = new \DOMDocument;
        $document->loadHTML($page->html(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $card = (new \DOMXPath($document))->query('//article[contains(@class, "dd-stat")][h2[normalize-space(.)="Total Mahasiswa Diampu"]]/p[contains(@class, "dd-stat-value")]');
        $this->assertCount(1, $card);
        $this->assertSame('4', trim($card->item(0)->textContent));
    }

    public function test_global_search_is_available_in_the_lecturer_navbar(): void
    {
        $this->get('/dosen')->assertOk()->assertSee('fi-global-search');
    }

    public function test_lecturer_can_expand_low_attendance_list(): void
    {
        foreach (range(1, 6) as $index) {
            $nim = '100'.$index;
            DB::table('mahasiswas')->insert(['nim' => $nim, 'nama_lengkap' => "Peserta {$index}", 'id_kelas' => 1]);
            DB::table('absensis')->insert(['id_pertemuan' => 1, 'nim' => $nim, 'status_kehadiran' => 'Alpha']);
        }

        Livewire::test(DosenDashboard::class)
            ->assertSee('Lihat semua')->assertDontSee('Andi')
            ->call('toggleLowAttendance')->assertSee('Tampilkan lebih sedikit')->assertSee('Andi')
            ->call('toggleLowAttendance')->assertDontSee('Andi');
    }
}
