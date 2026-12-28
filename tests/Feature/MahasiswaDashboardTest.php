<?php

namespace Tests\Feature;

use App\Filament\MahasiswaDashboard;
use App\Models\Mahasiswa;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MahasiswaDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-12-28 09:00:00'));

        Schema::create('program_studis', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_prodi');
        });
        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_prodi')->nullable();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedTinyInteger('semester')->nullable();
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
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->unsignedBigInteger('id_matkul');
            $table->unsignedBigInteger('id_ruangan');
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
        Schema::create('tugas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->string('judul_tugas');
            $table->dateTime('deadline')->nullable();
        });
        Schema::create('pengumpulan_tugas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_tugas');
            $table->string('nim');
        });
        Schema::create('moduls', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas')->nullable();
            $table->string('nidn_dosen')->nullable();
            $table->string('nama_modul');
            $table->text('isi_pengumuman')->nullable();
            $table->date('tanggal')->nullable();
        });

        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Informatika']);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Andi', 'id_prodi' => 1, 'id_kelas' => 1, 'semester' => 3],
            ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_prodi' => 1, 'id_kelas' => 2, 'semester' => 4],
            ['nim' => '003', 'nama_lengkap' => 'Citra', 'id_prodi' => 1, 'id_kelas' => null, 'semester' => 1],
        ]);
        DB::table('mata_kuliahs')->insert([
            ['id' => 1, 'nama_matkul' => 'Basis Data'],
            ['id' => 2, 'nama_matkul' => 'Kelas Lain'],
        ]);
        DB::table('ruangans')->insert(['id' => 1, 'nama_ruangan' => 'Lab Komputer']);

        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_scopes_data_and_shows_student_profile(): void
    {
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'hari' => 'Senin', 'jam_mulai' => '08:00:00', 'jam_selesai' => '10:00:00'],
            ['id' => 2, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'hari' => 'Senin', 'jam_mulai' => '13:00:00', 'jam_selesai' => '15:00:00'],
            ['id' => 3, 'id_kelas' => 2, 'id_matkul' => 2, 'id_ruangan' => 1, 'hari' => 'Senin', 'jam_mulai' => '09:30:00', 'jam_selesai' => '10:30:00'],
            ['id' => 4, 'id_kelas' => null, 'id_matkul' => 2, 'id_ruangan' => 1, 'hari' => 'Senin', 'jam_mulai' => '09:15:00', 'jam_selesai' => '10:15:00'],
            ['id' => 5, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'hari' => 'Selasa', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00'],
        ]);
        DB::table('pertemuans')->insert([
            ['id' => 1, 'id_jadwal' => 1],
            ['id' => 2, 'id_jadwal' => 3],
            ['id' => 3, 'id_jadwal' => 3],
            ['id' => 4, 'id_jadwal' => 1],
        ]);
        DB::table('absensis')->insert([
            ['id_pertemuan' => 1, 'nim' => '001', 'status_kehadiran' => 'Hadir'],
            ['id_pertemuan' => 2, 'nim' => '001', 'status_kehadiran' => 'Hadir'],
            ['id_pertemuan' => 3, 'nim' => '001', 'status_kehadiran' => 'hadir'],
            ['id_pertemuan' => 4, 'nim' => '001', 'status_kehadiran' => 'Alpha'],
            ['id_pertemuan' => 1, 'nim' => '002', 'status_kehadiran' => 'Alpha'],
        ]);
        DB::table('tugas')->insert([
            ['id' => 1, 'id_kelas' => 1, 'judul_tugas' => 'Sudah dikumpul', 'deadline' => '2026-12-28 09:10:00'],
            ['id' => 2, 'id_kelas' => 1, 'judul_tugas' => 'Terlambat', 'deadline' => '2026-12-27 09:00:00'],
            ['id' => 3, 'id_kelas' => 1, 'judul_tugas' => 'Tugas terdekat', 'deadline' => '2026-12-28 10:00:00'],
            ['id' => 4, 'id_kelas' => null, 'judul_tugas' => 'Tugas umum', 'deadline' => '2026-12-29 10:00:00'],
            ['id' => 5, 'id_kelas' => 2, 'judul_tugas' => 'Tugas kelas lain', 'deadline' => '2026-12-28 09:05:00'],
        ]);
        DB::table('pengumpulan_tugas')->insert([
            ['id_tugas' => 1, 'nim' => '001'],
            ['id_tugas' => 3, 'nim' => '002'],
        ]);
        DB::table('moduls')->insert([
            ['id' => 1, 'id_kelas' => 1, 'nidn_dosen' => '123', 'nama_modul' => 'Lama', 'isi_pengumuman' => 'Pengumuman lama', 'tanggal' => '2026-12-20'],
            ['id' => 2, 'id_kelas' => 1, 'nidn_dosen' => '123', 'nama_modul' => 'Terbaru', 'isi_pengumuman' => 'Pengumuman terbaru', 'tanggal' => '2026-12-27'],
            ['id' => 3, 'id_kelas' => 2, 'nidn_dosen' => '123', 'nama_modul' => 'Lain', 'isi_pengumuman' => 'Rahasia kelas lain', 'tanggal' => '2026-12-28'],
            ['id' => 4, 'id_kelas' => null, 'nidn_dosen' => '123', 'nama_modul' => 'Tanpa kelas', 'isi_pengumuman' => 'Rahasia tanpa kelas', 'tanggal' => '2026-12-28'],
            ['id' => 5, 'id_kelas' => 1, 'nidn_dosen' => null, 'nama_modul' => 'Tanpa dosen', 'isi_pengumuman' => 'Rahasia tanpa dosen', 'tanggal' => '2026-12-28'],
            ['id' => 6, 'id_kelas' => 1, 'nidn_dosen' => '123', 'nama_modul' => 'Kosong', 'isi_pengumuman' => '', 'tanggal' => '2026-12-28'],
            ['id' => 7, 'id_kelas' => 1, 'nidn_dosen' => '123', 'nama_modul' => 'Spasi', 'isi_pengumuman' => '   ', 'tanggal' => '2026-12-28'],
            ['id' => 8, 'id_kelas' => 1, 'nidn_dosen' => '123', 'nama_modul' => 'Null', 'isi_pengumuman' => null, 'tanggal' => '2026-12-28'],
        ]);

        $page = Livewire::test(MahasiswaDashboard::class)
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Ringkasan kehadiran, jadwal, dan pengumuman praktikum kamu</span>')
            ->assertSee('Andi')->assertSee('001')->assertSee('Informatika')->assertSee('Semester 3')
            ->assertSee('75%')->assertSee('3 dari 4')->assertSee('2 sesi')
            ->assertSee('Berlangsung')->assertSee('Berikutnya')->assertSee('13:00')
            ->assertSee('Pengumuman terbaru')->assertSee('Pengumuman lama')
            ->assertDontSee('Kelas Lain')->assertDontSee('Rahasia kelas lain')
            ->assertDontSee('Rahasia tanpa kelas')->assertDontSee('Rahasia tanpa dosen');
        $data = $page->get('dashboardData');

        $this->assertSame('001', $data['student']->nim);
        $this->assertSame(4, $data['attendanceTotal']);
        $this->assertSame(3, $data['attendancePresent']);
        $this->assertSame(75, $data['attendancePercent']);
        $this->assertSame([1, 2], $data['today']->pluck('id')->all());
        $this->assertSame(2, $data['next']->id);
        $this->assertSame('09:00:00', $data['time']);
        $this->assertSame(3, $data['pendingCount']);
        $this->assertSame('2026-12-28 10:00:00', Carbon::parse($data['nextDeadline'])->format('Y-m-d H:i:s'));
        $this->assertSame([2, 1], $data['announcements']->pluck('id')->all());
        $this->get('/mahasiswa')->assertOk()->assertSeeLivewire(MahasiswaDashboard::class)->assertSee('Semester 3');
    }

    public function test_null_class_excludes_schedules_and_announcements_but_keeps_own_attendance_and_general_tasks(): void
    {
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => null, 'id_matkul' => 1, 'id_ruangan' => 1, 'hari' => 'Senin', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00'],
            ['id' => 2, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'hari' => 'Senin', 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:00:00'],
        ]);
        DB::table('pertemuans')->insert(['id' => 1, 'id_jadwal' => 2]);
        DB::table('absensis')->insert([
            ['id_pertemuan' => 1, 'nim' => '003', 'status_kehadiran' => 'Hadir'],
            ['id_pertemuan' => 1, 'nim' => '003', 'status_kehadiran' => 'Hadir'],
            ['id_pertemuan' => 1, 'nim' => '003', 'status_kehadiran' => 'Izin'],
            ['id_pertemuan' => 1, 'nim' => '001', 'status_kehadiran' => 'Alpha'],
        ]);
        DB::table('tugas')->insert([
            ['id' => 1, 'id_kelas' => null, 'judul_tugas' => 'Umum', 'deadline' => '2026-12-29 09:00:00'],
            ['id' => 2, 'id_kelas' => 1, 'judul_tugas' => 'Kelas lain', 'deadline' => '2026-12-28 10:00:00'],
        ]);
        DB::table('moduls')->insert([
            ['id_kelas' => null, 'nidn_dosen' => '123', 'nama_modul' => 'Tanpa kelas', 'isi_pengumuman' => 'Rahasia tanpa kelas', 'tanggal' => '2026-12-28'],
            ['id_kelas' => 1, 'nidn_dosen' => '123', 'nama_modul' => 'Lain', 'isi_pengumuman' => 'Rahasia kelas lain', 'tanggal' => '2026-12-28'],
        ]);
        $this->actingAs(Mahasiswa::findOrFail('003'), 'mahasiswa');

        $page = Livewire::test(MahasiswaDashboard::class)
            ->assertSee('Citra')->assertSee('67%')
            ->assertSee('Tidak ada jadwal praktikum hari ini.')
            ->assertSee('Belum ada pengumuman terbaru.')
            ->assertDontSee('Rahasia tanpa kelas')->assertDontSee('Rahasia kelas lain');
        $data = $page->get('dashboardData');
        $this->assertSame(3, $data['attendanceTotal']);
        $this->assertSame(2, $data['attendancePresent']);
        $this->assertSame(67, $data['attendancePercent']);
        $this->assertCount(0, $data['today']);
        $this->assertNull($data['next']);
        $this->assertCount(0, $data['announcements']);
        $this->assertSame(1, $data['pendingCount']);
        $this->assertSame('2026-12-29 09:00:00', Carbon::parse($data['nextDeadline'])->format('Y-m-d H:i:s'));
        $this->get('/mahasiswa')->assertOk()->assertSee('Citra');
    }

    public function test_empty_dashboard_and_expired_only_deadlines(): void
    {
        $page = Livewire::test(MahasiswaDashboard::class)
            ->assertSee('Belum ada data kehadiran')
            ->assertSee('Tidak ada jadwal praktikum hari ini.')
            ->assertSee('Tidak ada sesi berikutnya')
            ->assertSee('Tidak ada tenggat berikutnya')
            ->assertSee('Belum ada pengumuman terbaru.');
        $data = $page->get('dashboardData');
        $this->assertSame(0, $data['attendanceTotal']);
        $this->assertSame(0, $data['attendancePresent']);
        $this->assertNull($data['attendancePercent']);
        $this->assertCount(0, $data['today']);
        $this->assertNull($data['next']);
        $this->assertSame(0, $data['pendingCount']);
        $this->assertNull($data['nextDeadline']);
        $this->assertCount(0, $data['announcements']);

        DB::table('tugas')->insert(['id_kelas' => 1, 'judul_tugas' => 'Terlambat', 'deadline' => '2026-12-27 09:00:00']);
        $data = Livewire::test(MahasiswaDashboard::class)->assertSee('Tidak ada tenggat berikutnya')->get('dashboardData');
        $this->assertSame(1, $data['pendingCount']);
        $this->assertNull($data['nextDeadline']);
        $this->get('/mahasiswa')->assertOk()->assertSee('Belum ada data kehadiran');
    }

    public function test_dashboard_requires_student_authentication(): void
    {
        auth('mahasiswa')->logout();

        $this->get('/mahasiswa')->assertRedirect();
        Livewire::test(MahasiswaDashboard::class)->assertForbidden();
    }
}
