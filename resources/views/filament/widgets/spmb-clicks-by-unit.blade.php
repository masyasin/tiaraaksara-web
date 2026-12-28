<x-filament-widgets::widget class="tiara-units">
    <x-filament::section
        heading='Klik "Daftar" per jenjang'
        description="30 hari terakhir"
    >
        <ul class="tiara-bars" wire:poll.5s>
            @foreach ($rows as $row)
                <li @class(['tiara-bars-row', 'tiara-bars-row--empty' => $row['total'] === 0]) wire:key="jenjang-{{ $row['slug'] }}">
                    <span class="tiara-bars-label">{{ $row['label'] }}</span>
                    <span class="tiara-bars-track" aria-hidden="true">
                        <span class="tiara-bars-fill" style="--tiara-bar: {{ $row['share'] }}"></span>
                    </span>
                    <span class="tiara-bars-value">{{ $row['total'] }}</span>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
