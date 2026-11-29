<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * 6 unit + tema/fakta/pilar/jadwal dari prototipe (04 §8, 07 §2.3).
 * Idempoten: kunci unik `slug`.
 */
final class UnitSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const LEVELS = [
        'tkq' => 'tk',
        'tkit' => 'tk',
        'sdit' => 'sd',
        'smpit' => 'smp',
        'smkit' => 'smk',
        'pesantren' => 'pesantren',
    ];

    public function run(): void
    {
        $site = PrototypeData::site();
        /** @var array<string, mixed> $contact */
        $contact = is_array($site['contact'] ?? null) ? $site['contact'] : [];
        $whatsapp = (string) ($contact['whatsapp'] ?? '');

        foreach (PrototypeData::units() as $index => $unit) {
            $slug = (string) $unit['id'];

            Unit::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'short_name' => (string) $unit['short'],
                    'name' => (string) $unit['name'],
                    'full_name' => (string) $unit['full'],
                    'arabic_name' => (string) $unit['arabic'],
                    'level' => self::LEVELS[$slug] ?? 'sd',
                    'age_label' => (string) $unit['age'],
                    'tagline' => (string) $unit['tagline'],
                    'intro' => (string) $unit['intro'],
                    'program_title' => (string) $unit['programTitle'],
                    'day_title' => (string) $unit['dayTitle'],
                    'theme' => PrototypeData::theme($unit),
                    'facts' => array_map(
                        static fn (array $fact): array => [
                            'label' => (string) ($fact['k'] ?? ''),
                            'value' => (string) ($fact['v'] ?? ''),
                        ],
                        is_array($unit['facts'] ?? null) ? $unit['facts'] : [],
                    ),
                    'pillars' => array_map(
                        static fn (array $pillar): array => [
                            'title' => (string) ($pillar['t'] ?? ''),
                            'description' => (string) ($pillar['d'] ?? ''),
                        ],
                        is_array($unit['pillars'] ?? null) ? $unit['pillars'] : [],
                    ),
                    'schedule' => array_map(
                        static fn (array $row): array => [
                            'time' => (string) ($row['time'] ?? ''),
                            'label' => (string) ($row['t'] ?? ''),
                        ],
                        is_array($unit['day'] ?? null) ? $unit['day'] : [],
                    ),
                    'whatsapp_e164' => $whatsapp !== '' ? Str::limit($whatsapp, 16, '') : null,
                    'spmb_status' => 'closed',
                    'seo_title' => Str::limit((string) $unit['name'], 70, ''),
                    'seo_description' => Str::limit((string) $unit['tagline'], 170, ''),
                    'is_active' => true,
                    'sort_order' => (int) $index,
                ],
            );
        }
    }
}
