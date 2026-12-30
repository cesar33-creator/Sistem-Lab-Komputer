<?php

namespace Tests\Unit;

use App\Models\JadwalLab;
use App\Models\Kelas;
use App\Models\ProgramStudi;
use App\Support\TeachingScheduleLabel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TeachingScheduleLabelTest extends TestCase
{
    #[DataProvider('labels')]
    public function test_it_formats_available_parts(?string $class, ?string $program, ?string $schedule, string $expected): void
    {
        $kelas = $class === null ? null : (new Kelas(['nama_kelas' => $class]))
            ->setRelation('programStudi', $program === null ? null : (new ProgramStudi)->forceFill(['nama_prodi' => $program]));
        $jadwal = (new JadwalLab(['nama_kelas' => $schedule]))->setRelation('kelas', $kelas);

        $this->assertSame($expected, TeachingScheduleLabel::for($jadwal));
    }

    public static function labels(): array
    {
        return [
            'complete' => ['Reguler A', 'Informatika', '2026-IF-A2', 'Reguler A · Informatika · 2026-IF-A2'],
            'same as class' => ['Reguler A', 'Informatika', ' reguler a ', 'Reguler A · Informatika'],
            'missing program' => ['Reguler A', null, '2026-IF-A2', 'Reguler A · 2026-IF-A2'],
            'missing class' => [null, null, '2026-IF-A2', '2026-IF-A2'],
            'nothing available' => [null, null, '-', 'Kelas tidak diketahui'],
        ];
    }

    public function test_it_combines_distinct_schedule_names(): void
    {
        $kelas = (new Kelas(['nama_kelas' => 'Reguler A']))
            ->setRelation('programStudi', new ProgramStudi(['nama_prodi' => 'Informatika']));
        $schedules = collect(['2026-IF-A1', '2026-IF-A2', ' 2026-if-a1 ', 'Reguler A', '-'])
            ->map(fn (string $name) => (new JadwalLab(['nama_kelas' => $name]))->setRelation('kelas', $kelas));

        $this->assertSame('Reguler A · Informatika · 2026-IF-A1, 2026-IF-A2', TeachingScheduleLabel::forMany($schedules));
        $this->assertSame('Kelas tidak diketahui', TeachingScheduleLabel::forMany(collect()));
    }
}
