<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Unit>
 */
class UnitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::lower(fake()->unique()->lexify('????'));

        return [
            'slug' => $slug,
            'short_name' => Str::upper($slug),
            'name' => 'Unit '.Str::upper($slug),
            'full_name' => 'Sekolah Islam '.Str::upper($slug),
            'arabic_name' => null,
            'level' => 'sd',
            'age_label' => '6–12 tahun',
            'tagline' => 'Belajar dengan adab dan prestasi',
            'intro' => 'Unit contoh untuk pengujian otorisasi.',
            'program_title' => 'Program',
            'day_title' => 'Jadwal',
            'theme' => ['brand' => '#1D5FA8', 'deep' => '#0D3A2D', 'accent' => '#C54F35', 'soft' => '#E8F0F8', 'night' => false],
            'facts' => [['label' => 'Usia', 'value' => '6–12 tahun']],
            'pillars' => [['title' => 'Adab', 'description' => 'Adab sebelum ilmu.']],
            'schedule' => [['time' => '07.00', 'label' => 'Masuk']],
            'whatsapp_e164' => null,
            'spmb_status' => 'closed',
            'spmb_period_label' => null,
            'spmb_url' => null,
            'seo_title' => null,
            'seo_description' => null,
            'is_active' => true,
            'sort_order' => 0,
            'lock_version' => 1,
        ];
    }
}
