<?php

namespace Tests\Feature;

use App\Filament\Resources\DosenResource\Widgets\DosenStatsOverview;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class DosenStatsOverviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('dosens', function (Blueprint $table): void {
            $table->string('nidn')->primary();
            $table->unsignedBigInteger('id_prodi')->nullable();
        });
    }

    public function test_stat_description_counts_distinct_programs_with_lecturers(): void
    {
        DB::table('dosens')->insert([
            ['nidn' => '1', 'id_prodi' => 1],
            ['nidn' => '2', 'id_prodi' => 1],
            ['nidn' => '3', 'id_prodi' => 2],
            ['nidn' => '4', 'id_prodi' => null],
        ]);

        Livewire::test(DosenStatsOverview::class)
            ->assertSee('Total Dosen')
            ->assertSee('4')
            ->assertSee('Terdaftar di 2 program studi')
            ->assertDontSee('16 aktif');
    }

    public function test_empty_data_does_not_show_fabricated_status_counts(): void
    {
        Livewire::test(DosenStatsOverview::class)
            ->assertSee('Total Dosen')
            ->assertSee('0')
            ->assertSee('Terdaftar di 0 program studi')
            ->assertDontSee('cuti');
    }
}
