@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    <x-filament::section
        heading="Sesi Aktif"
        description="Perangkat yang sedang masuk ke akun Anda. Cabut sesi yang tidak Anda kenali (SEC-024)."
        :icon="Heroicon::OutlinedComputerDesktop"
    >
        <x-slot name="afterHeader">
            <x-filament::button
                color="danger"
                size="sm"
                icon="heroicon-o-x-circle"
                wire:click="revokeOthers"
                wire:confirm="Cabut semua sesi lain selain yang sedang Anda pakai?"
            >
                Cabut semua sesi lain
            </x-filament::button>
        </x-slot>

        <div style="overflow-x: auto; margin: -1.5rem;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="padding: 0.75rem 1.5rem; text-align: start; font-size: 0.75rem; font-weight: 600; border-bottom: 1px solid var(--gray-200, #e5e7eb);">Alamat IP</th>
                        <th style="padding: 0.75rem 1rem; text-align: start; font-size: 0.75rem; font-weight: 600; border-bottom: 1px solid var(--gray-200, #e5e7eb);">Perangkat</th>
                        <th style="padding: 0.75rem 1rem; text-align: start; font-size: 0.75rem; font-weight: 600; border-bottom: 1px solid var(--gray-200, #e5e7eb);">Aktivitas terakhir</th>
                        <th style="padding: 0.75rem 1.5rem; border-bottom: 1px solid var(--gray-200, #e5e7eb);"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->sessions() as $session)
                        <tr>
                            <td style="padding: 0.75rem 1.5rem; font-size: 0.875rem; white-space: nowrap; border-bottom: 1px solid var(--gray-100, #f3f4f6);">{{ $session['ip_address'] ?? '—' }}</td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.875rem; max-width: 20rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; border-bottom: 1px solid var(--gray-100, #f3f4f6);">{{ $session['user_agent'] ?? '—' }}</td>
                            <td style="padding: 0.75rem 1rem; font-size: 0.875rem; white-space: nowrap; border-bottom: 1px solid var(--gray-100, #f3f4f6);">
                                {{ $session['last_activity']->timezone('Asia/Jakarta')->format('d M Y H:i') }}
                            </td>
                            <td style="padding: 0.75rem 1.5rem; text-align: end; border-bottom: 1px solid var(--gray-100, #f3f4f6);">
                                @if ($session['is_current'])
                                    <x-filament::badge color="success" :icon="Heroicon::OutlinedCheckCircle">
                                        Sesi ini
                                    </x-filament::badge>
                                @else
                                    <x-filament::button
                                        size="sm"
                                        color="gray"
                                        wire:click="revoke('{{ $session['id'] }}')"
                                        wire:confirm="Cabut sesi ini?"
                                    >
                                        Cabut
                                    </x-filament::button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding: 2rem 1.5rem; text-align: center; font-size: 0.875rem;">
                                Tidak ada sesi aktif.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
