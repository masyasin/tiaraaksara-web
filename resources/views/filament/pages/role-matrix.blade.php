@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    <x-filament::section
        heading="Matriks Role × Permission"
        description="Sumber data langsung dari Role::permissions() — selalu sama dengan yang ditegakkan AccessSeeder (06 §4)."
        :icon="Heroicon::OutlinedShieldCheck"
    >
        <div style="overflow-x: auto; margin: -1.5rem;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="padding: 0.75rem 1.5rem; text-align: start; font-size: 0.75rem; font-weight: 600; border-bottom: 1px solid var(--gray-200, #e5e7eb);">
                            Permission
                        </th>
                        @foreach ($this->roles() as $role)
                            <th style="padding: 0.75rem 1rem; text-align: center; font-size: 0.75rem; font-weight: 600; border-bottom: 1px solid var(--gray-200, #e5e7eb);">
                                {{ $role['label'] }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->permissions() as $permission)
                        <tr>
                            <td style="padding: 0.75rem 1.5rem; font-size: 0.875rem; font-weight: 500; border-bottom: 1px solid var(--gray-100, #f3f4f6); white-space: nowrap;">
                                {{ $permission->label() }}
                            </td>
                            @foreach ($this->roles() as $role)
                                <td style="padding: 0.75rem 1rem; text-align: center; border-bottom: 1px solid var(--gray-100, #f3f4f6);">
                                    @if (in_array($permission->value, $role['permissions'], true))
                                        <x-filament::badge color="success" :icon="Heroicon::OutlinedCheck" />
                                    @else
                                        <x-filament::badge color="gray" :icon="Heroicon::OutlinedMinus" />
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
