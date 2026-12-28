<x-filament-panels::page>
    <x-filament-panels::form id="form" wire:submit="save">
        <x-filament::section>
            @php
                $mahasiswa = $this->getUser();
                $initials = collect(preg_split('/\s+/u', trim($mahasiswa->nama_lengkap)))
                    ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
            @endphp
            <div style="display: flex; align-items: center; gap: 14px; padding-bottom: 20px; margin-bottom: 22px; border-bottom: 1px solid #e5e7eb;">
                <div aria-hidden="true" style="display: grid; place-items: center; width: 56px; height: 56px; flex-shrink: 0; border-radius: 50%; background: #a50f12; color: white; font-size: 19px; font-weight: 700;">{{ $initials ?: 'M' }}</div>
                <div>
                    <p style="font-size: 15px; font-weight: 700;">{{ $mahasiswa->nama_lengkap }}</p>
                    <p style="font-size: 12px; color: #6b7280;">{{ $mahasiswa->nim }}</p>
                </div>
            </div>

            {{ $this->form }}

            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e5e7eb;">
                <x-filament-panels::form.actions
                    :actions="$this->getCachedFormActions()"
                    :full-width="$this->hasFullWidthFormActions()"
                />
            </div>
        </x-filament::section>
    </x-filament-panels::form>
</x-filament-panels::page>
