@php
    $initials = collect(preg_split('/\s+/u', trim($dosen->nama_dosen)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center;">
    @if ($dosen->foto)
        <img src="{{ route('dosen.foto') }}" alt="Foto {{ $dosen->nama_dosen }}" style="width: 82px; height: 82px; border-radius: 50%; object-fit: cover;">
    @else
        <div aria-hidden="true" style="display: grid; place-items: center; width: 82px; height: 82px; border-radius: 50%; background: #a50f12; color: white; font-size: 24px; font-weight: 700;">{{ $initials ?: 'D' }}</div>
    @endif
    <p style="font-size: 15px; font-weight: 700;">{{ $dosen->nama_dosen }}</p>
    <p style="font-size: 12px; color: #6b7280;">
        Dosen
        @if ($dosen->programStudi?->nama_prodi)
            · {{ $dosen->programStudi->nama_prodi }}
        @endif
    </p>
</div>
