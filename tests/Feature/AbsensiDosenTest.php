<?php

namespace Tests\Feature;

use App\Filament\Resources\AbsensiResource\Pages\ListAbsensis;
use App\Filament\Resources\AbsensiResource\Pages\RekapAbsensi;
use App\Models\Dosen;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class AbsensiDosenTest extends TestCase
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
            $table->unsignedBigInteger('id_prodi')->nullable()->default(1);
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
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->string('nama_kelas');
            $table->string('nidn_dosen');
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });
        Schema::create('pertemuans', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_jadwal');
            $table->integer('pertemuan_ke');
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
            $table->decimal('progres', 5, 2);
            $table->timestamps();
        });

        DB::table('dosens')->insert([['nidn' => '123', 'nama_dosen' => 'Dosen'], ['nidn' => '999', 'nama_dosen' => 'Lain']]);
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->insert([['id' => 1, 'nama_kelas' => 'Reguler A', 'id_prodi' => 1], ['id' => 2, 'nama_kelas' => 'Reguler B', 'id_prodi' => 1]]);
        DB::table('mata_kuliahs')->insert([['id' => 1, 'nama_matkul' => 'Basis Data'], ['id' => 2, 'nama_matkul' => 'Pemrograman']]);
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123', 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 2, 'id_kelas' => 1, 'id_matkul' => 2, 'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123', 'hari' => 'Selasa', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 3, 'id_kelas' => 2, 'id_matkul' => 1, 'nama_kelas' => 'Reguler B', 'nidn_dosen' => '999', 'hari' => 'Rabu', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
        ]);
        DB::table('pertemuans')->insert([
            ['id' => 1, 'id_jadwal' => 1, 'pertemuan_ke' => 1],
            ['id' => 2, 'id_jadwal' => 2, 'pertemuan_ke' => 1],
            ['id' => 3, 'id_jadwal' => 3, 'pertemuan_ke' => 1],
        ]);
        DB::table('mahasiswas')->insert([['nim' => '001', 'nama_lengkap' => 'Andi', 'id_kelas' => 1], ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_kelas' => 2]]);
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
    }

    public function test_dropdown_shows_only_assigned_class_and_course_and_saves_separately(): void
    {
        $page = Livewire::test(ListAbsensis::class)
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2 · Basis Data')->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2 · Pemrograman')
            ->assertDontSee('Reguler B · Teknik Informatika · Basis Data')
            ->assertSet('jadwalId', 1)->assertSet('pertemuan', 1)
            ->call('setStatus', '001', 'Hadir')->call('simpan')
            ->set('jadwalId', 2)->assertSet('pertemuan', 2)
            ->call('setStatus', '001', 'Sakit')->call('simpan');
        $this->assertDatabaseHas('absensis', ['nim' => '001', 'id_pertemuan' => 1, 'status_kehadiran' => 'Hadir']);
        $this->assertDatabaseHas('absensis', ['nim' => '001', 'id_pertemuan' => 2, 'status_kehadiran' => 'Sakit']);
        $page->set('jadwalId', 1)->assertSet('status.001', 'Hadir');
    }

    public function test_recap_dropdown_uses_full_label_and_keeps_schedule_values(): void
    {
        Livewire::test(RekapAbsensi::class)
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2 · Basis Data')
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2 · Pemrograman')
            ->assertDontSee('Reguler B · Teknik Informatika')
            ->assertSeeHtml('value="1"')->assertSeeHtml('value="2"')
            ->assertDontSeeHtml('value="3"');
    }

    public function test_attendance_and_recap_include_students_from_other_programs_in_assigned_class(): void
    {
        DB::table('mahasiswas')->insert([
            ['nim' => '003', 'nama_lengkap' => 'Mahasiswa Sistem Informasi', 'id_kelas' => 1, 'id_prodi' => 2],
        ]);

        $page = Livewire::test(ListAbsensis::class)
            ->assertSee('Mahasiswa Sistem Informasi')
            ->assertSee('Andi')
            ->assertDontSee('Budi')
            ->set('status.002', 'Hadir')
            ->call('setStatus', '003', 'Hadir');
        $this->assertSame(1, $page->get('rekap')['Hadir']);
        $page->call('simpan');
        $this->assertDatabaseHas('absensis', ['nim' => '003', 'id_pertemuan' => 1, 'status_kehadiran' => 'Hadir']);
        $this->assertDatabaseMissing('absensis', ['nim' => '002', 'id_pertemuan' => 1]);

        $rekap = Livewire::test(RekapAbsensi::class)->get('dataRekap');
        $this->assertSame(['001', '003'], $rekap->pluck('nim')->all());

        Livewire::test(ListAbsensis::class)->call('setStatus', '002', 'Hadir')->assertForbidden();
    }

    public function test_other_schedules_and_meetings_cannot_be_used(): void
    {
        Livewire::test(ListAbsensis::class)->set('pertemuan', 3)->call('simpan');
        $this->assertDatabaseCount('absensis', 0);
        try {
            Livewire::test(ListAbsensis::class)->set('jadwalId', 3);
            $this->fail('Jadwal dosen lain tidak boleh diakses.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame('App\Models\JadwalLab', $exception->getModel());
        }
    }

    public function test_recap_only_includes_meetings_for_selected_course(): void
    {
        DB::table('absensis')->insert([
            ['nim' => '001', 'id_pertemuan' => 1, 'status_kehadiran' => 'Hadir', 'progres' => 10],
            ['nim' => '001', 'id_pertemuan' => 2, 'status_kehadiran' => 'Sakit', 'progres' => 0],
        ]);
        $page = Livewire::test(RekapAbsensi::class);
        $row = $page->get('dataRekap')->first();
        $this->assertSame(1, $row['hadir']);
        $this->assertSame(0, $row['sakit']);
        $page->set('jadwalId', 2);
        $row = $page->get('dataRekap')->first();
        $this->assertSame(0, $row['hadir']);
        $this->assertSame(1, $row['sakit']);
    }

    public function test_schedule_is_preserved_when_returning_from_recap(): void
    {
        Livewire::withQueryParams(['jadwalId' => 2])->test(RekapAbsensi::class)
            ->assertSet('jadwalId', 2)
            ->call('kembaliKeAbsensi')
            ->assertRedirect(route('filament.dosen.resources.absensis.index', ['jadwalId' => 2]));
        Livewire::withQueryParams(['jadwalId' => 2])->test(ListAbsensis::class)
            ->assertSet('jadwalId', 2)->assertSet('pertemuan', 2);
    }

    public function test_no_meetings_shows_message_and_does_not_save(): void
    {
        DB::table('pertemuans')->where('id_jadwal', 2)->delete();
        Livewire::test(ListAbsensis::class)->set('jadwalId', 2)
            ->assertSet('pertemuan', null)->assertSee('Belum ada pertemuan untuk jadwal ini')
            ->call('simpan');
        $this->assertDatabaseCount('absensis', 0);
    }

    public function test_duplicate_class_course_schedules_are_distinguishable(): void
    {
        DB::table('jadwal_labs')->insert([
            'id' => 4, 'id_kelas' => 1, 'id_matkul' => 1, 'nama_kelas' => '2026-IF-A2',
            'nidn_dosen' => '123', 'hari' => 'Kamis', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
        ]);
        Livewire::test(ListAbsensis::class)
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2 · Basis Data (Senin 08:00 - 10:00, jadwal 1)')
            ->assertSee('Reguler A · Teknik Informatika · 2026-IF-A2 · Basis Data (Kamis 08:00 - 10:00, jadwal 4)');
    }

    public function test_no_assigned_schedules_does_not_show_other_classes(): void
    {
        DB::table('jadwal_labs')->where('nidn_dosen', '123')->delete();
        Livewire::test(ListAbsensis::class)->assertSet('jadwalId', null)
            ->assertSee('Belum ada kelas diampu')->assertDontSee('Reguler B · Teknik Informatika · Basis Data');
    }
}
