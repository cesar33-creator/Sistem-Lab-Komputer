<?php

namespace Tests\Feature;

use App\Filament\Resources\KelasResource\Pages\ListKelas;
use App\Models\Dosen;
use Filament\Facades\Filament;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class KelasDosenTest extends TestCase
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
            $table->unsignedBigInteger('id_kelas')->nullable();
        });
        Schema::create('jadwal_labs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('id_kelas');
            $table->unsignedBigInteger('id_matkul');
            $table->unsignedBigInteger('id_ruangan');
            $table->string('nama_kelas');
            $table->string('nidn_dosen')->nullable();
            $table->string('hari');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
        });

        DB::table('dosens')->insert([
            ['nidn' => '123', 'nama_dosen' => 'Dosen Pertama'],
            ['nidn' => '999', 'nama_dosen' => 'Dosen Lain'],
        ]);
        DB::table('program_studis')->insert(['id' => 1, 'nama_prodi' => 'Teknik Informatika']);
        DB::table('kelas')->insert([
            ['id' => 1, 'nama_kelas' => 'Kelas A', 'id_prodi' => 1],
            ['id' => 2, 'nama_kelas' => 'Kelas B', 'id_prodi' => 1],
        ]);
        DB::table('mata_kuliahs')->insert([
            ['id' => 1, 'nama_matkul' => 'Basis Data'],
            ['id' => 2, 'nama_matkul' => 'Sistem Operasi'],
        ]);
        DB::table('ruangans')->insert([
            ['id' => 1, 'nama_ruangan' => 'Lab Komputer 1'],
            ['id' => 2, 'nama_ruangan' => 'Lab Komputer 2'],
        ]);
        DB::table('mahasiswas')->insert([
            ['nim' => '001', 'id_kelas' => 1],
            ['nim' => '002', 'id_kelas' => 1],
            ['nim' => '003', 'id_kelas' => 2],
        ]);

        Filament::setCurrentPanel(Filament::getPanel('dosen'));
        $this->actingAs(Dosen::query()->findOrFail('123'), 'dosen');
    }

    public function test_instructor_sees_only_own_scheduled_classes(): void
    {
        DB::table('jadwal_labs')->insert([
            [
                'id_kelas' => 1, 'id_matkul' => 1, 'id_ruangan' => 1,
                'nama_kelas' => '2026-IF-A2', 'nidn_dosen' => '123', 'hari' => 'Senin',
                'jam_mulai' => '08:00:00', 'jam_selesai' => '10:30:00',
            ],
            [
                'id_kelas' => 2, 'id_matkul' => 2, 'id_ruangan' => 2,
                'nama_kelas' => 'Kelas B', 'nidn_dosen' => '999', 'hari' => 'Selasa',
                'jam_mulai' => '13:00:00', 'jam_selesai' => '15:30:00',
            ],
        ]);

        Livewire::test(ListKelas::class)
            ->assertSee('Kelas Saya')
            ->assertSeeHtml('<span class="text-sm text-gray-500 dark:text-gray-400">Daftar kelas praktikum yang diampu</span>')
            ->assertSee('Kelas Diampu')
            ->assertSee('Basis Data')
            ->assertSee('Kelas A · Teknik Informatika · 2026-IF-A2')
            ->assertSee('2 mahasiswa')
            ->assertSee('08.00–10.30')
            ->assertSee('Lab Komputer 1')
            ->assertDontSee('Sistem Operasi')
            ->assertDontSee('Kelas B')
            ->assertDontSee('Lab Komputer 2');
    }

    public function test_instructor_without_schedule_sees_empty_state(): void
    {
        Livewire::test(ListKelas::class)
            ->assertSee('Kelas Diampu')
            ->assertSee('Belum ada kelas praktikum yang diampu.');
    }
}
