<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nilai Praktikum</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; }
        h1 { font-size: 18px; margin-bottom: 5px; }
        p { margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 7px; border: 1px solid #d1d5db; text-align: left; }
        th { background: #f3f4f6; }
    </style>
</head>
<body>
    <h1>Nilai Praktikum</h1>
    <p>{{ $schedule->mataKuliah?->nama_matkul }} - {{ $schedule->kelas?->nama_kelas }}</p>
    <p>{{ $semester === 'unknown' ? 'Semester belum ditentukan' : 'Semester '.$semester.' ('.((int) $semester % 2 ? 'Ganjil' : 'Genap').')' }}</p>
    <p>Bobot: Modul 20%, Tugas 20%, UTS 30%, UAS 30%. Lulus: grade C atau lebih tinggi.</p>
    <table>
        <thead><tr><th>Nama</th><th>NIM</th><th>Modul</th><th>Tugas</th><th>UTS</th><th>UAS</th><th>Nilai Akhir</th><th>Grade</th></tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row['name'] }}</td><td>{{ $row['nim'] }}</td>
                    @foreach (['modul', 'tugas', 'uts', 'uas'] as $field)
                        <td>{{ filled($row['scores'][$field] ?? null) ? $row['scores'][$field] : '-' }}</td>
                    @endforeach
                    <td>{{ $row['final'] ?? '-' }}</td><td>{{ $row['grade'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="8">Belum ada mahasiswa di kelas ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p>Rata-rata: {{ $summary['average'] ?? '-' }} | Tertinggi: {{ $summary['highest'] ?? '-' }} | Terendah: {{ $summary['lowest'] ?? '-' }} | Lulus: {{ $summary['passed'] }} dari {{ $summary['graded'] }} mahasiswa yang dinilai</p>
</body>
</html>
