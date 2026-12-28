<?php

namespace Tests\Feature;

use App\Filament\Resources\JadwalLabResource;
use App\Filament\Resources\JadwalLabResource\Pages\ListJadwalLabs;
use App\Models\Dosen;
use App\Models\JadwalLab;
use App\Models\Mahasiswa;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class JadwalMahasiswaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('mahasiswas', function (Blueprint $table): void {
            $table->string('nim')->primary();
            $table->string('nama_lengkap');
            $table->unsignedBigInteger('id_kelas')->nullable();
        });
        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->string('nama_dosen');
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
            $table->string('nama_kelas');
            $table->string('nidn_dosen')->nullable();
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });

        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'nama_lengkap' => 'Andi', 'id_kelas' => 1],
            ['nim' => '002', 'nama_lengkap' => 'Budi', 'id_kelas' => 2],
            ['nim' => '003', 'nama_lengkap' => 'Citra', 'id_kelas' => null],
        ]);
        DB::table('dosens')->insert([
            ['nidn' => '123', 'nama_dosen' => 'Dosen Pertama'],
            ['nidn' => '999', 'nama_dosen' => 'Dosen Lain'],
        ]);
        DB::table('mata_kuliahs')->insert([
            ['id' => 1, 'nama_matkul' => 'Basis Data'],
            ['id' => 2, 'nama_matkul' => 'Sistem Operasi'],
            ['id' => 3, 'nama_matkul' => 'Jaringan'],
            ['id' => 4, 'nama_matkul' => 'Tanpa Kelas'],
        ]);
        DB::table('ruangans')->insert(['id' => 1, 'nama_ruangan' => 'Lab 1']);
        DB::table('jadwal_labs')->insert([
            ['id' => 1, 'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1, 'nama_kelas' => 'A', 'nidn_dosen' => '123', 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 2, 'id_kelas' => 2, 'id_matkul' => 2, 'id_ruangan' => 1, 'nama_kelas' => 'B', 'nidn_dosen' => '123', 'hari' => 'Selasa', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 3, 'id_kelas' => 1, 'id_matkul' => 3, 'id_ruangan' => 1, 'nama_kelas' => 'A', 'nidn_dosen' => '999', 'hari' => 'Rabu', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
            ['id' => 4, 'id_kelas' => null, 'id_matkul' => 4, 'id_ruangan' => 1, 'nama_kelas' => '-', 'nidn_dosen' => null, 'hari' => 'Kamis', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'],
        ]);
    }

    public function test_students_see_only_schedules_for_their_class(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('001'), 'mahasiswa');

        Livewire::test(ListJadwalLabs::class)
            ->assertCanSeeTableRecords(JadwalLab::whereIn('id', [1, 3])->get())
            ->assertCanNotSeeTableRecords(JadwalLab::whereIn('id', [2, 4])->get());

        $this->actingAs(Mahasiswa::findOrFail('002'), 'mahasiswa');
        Livewire::test(ListJadwalLabs::class)
            ->assertCanSeeTableRecords(JadwalLab::whereKey(2)->get())
            ->assertCanNotSeeTableRecords(JadwalLab::whereIn('id', [1, 3, 4])->get());
    }

    public function test_student_without_a_class_sees_no_schedules_even_if_schedule_class_is_null(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));
        $this->actingAs(Mahasiswa::findOrFail('003'), 'mahasiswa');

        Livewire::test(ListJadwalLabs::class)
            ->assertCanNotSeeTableRecords(JadwalLab::all());
        $this->assertSame(0, JadwalLabResource::getEloquentQuery()->count());
    }

    public function test_unauthenticated_student_query_returns_no_schedules(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('mahasiswa'));

        $this->assertSame(0, JadwalLabResource::getEloquentQuery()->count());
    }

    public function test_admin_still_sees_all_schedules(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new User(['name' => 'Admin']), 'web');

        Livewire::test(ListJadwalLabs::class)
            ->assertCanSeeTableRecords(JadwalLab::all());
    }

    public function test_instructor_still_sees_only_own_schedules_across_classes(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::findOrFail('123'), 'dosen');

        Livewire::test(ListJadwalLabs::class)
            ->assertCanSeeTableRecords(JadwalLab::whereIn('id', [1, 2])->get())
            ->assertCanNotSeeTableRecords(JadwalLab::whereIn('id', [3, 4])->get());
    }
}
