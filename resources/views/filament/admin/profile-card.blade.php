@php
    $initials = collect(preg_split('/\s+/u', trim($admin->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp
<div style="display: flex; flex-direction: column; align-items: center; gap: 10px; text-align: center;">
    @if ($admin->foto)
        <img src="{{ route('admin.foto') }}" alt="Foto {{ $admin->name }}" style="width: 82px; height: 82px; border-radius: 50%; object-fit: cover;">
    @else
        <div aria-hidden="true" style="display: grid; place-items: center; width: 82px; height: 82px; border-radius: 50%; background: #a50f12; color: white; font-size: 24px; font-weight: 700;">{{ $initials ?: 'A' }}</div>
    @endif
    <p style="font-size: 15px; font-weight: 700;">{{ $admin->name }}</p>
    <p style="font-size: 12px; color: #6b7280;">Administrator</p>
</div>
