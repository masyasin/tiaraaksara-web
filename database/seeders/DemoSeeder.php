<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Faq;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Data demo untuk `local`/`staging` saja (04 §8, 10 §2): satu akun per role,
 * satu revisi contoh, dan klik SPMB 30 hari.
 *
 * Seeder ini **menolak jalan** di produksi sebelum menulis apa pun; data
 * contoh tidak boleh ikut ke situs yayasan.
 */
final class DemoSeeder extends Seeder
{
    public const PASSWORD = 'TiaraAksara2026!';

    public function run(): void
    {
        if (! app()->environment(['local', 'staging'])) {
            throw new RuntimeException('DemoSeeder hanya boleh dijalankan pada local/staging.');
        }

        $units = Unit::query()->get()->keyBy('slug');
        $sdit = $units->get('sdit');
        $tkit = $units->get('tkit');

        $accounts = [
            ['super@tiara.test', 'Super Admin Demo', Role::SuperAdmin, null],
            ['yayasan@tiara.test', 'Admin Yayasan Demo', Role::AdminYayasan, null],
            ['admin.sdit@tiara.test', 'Admin SDIT Demo', Role::AdminUnit, $sdit],
            ['admin.tkit@tiara.test', 'Admin TKIT Demo', Role::AdminUnit, $tkit],
            ['editor.sdit@tiara.test', 'Editor SDIT Demo', Role::EditorKonten, $sdit],
        ];

        foreach ($accounts as [$email, $name, $role, $unit]) {
            $user = User::query()->updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(self::PASSWORD),
                    'status' => 'active',
                    'all_units' => $role->isYayasanWide(),
                    'must_change_password' => false,
                    'email_verified_at' => now(),
                ],
            );

            if (! $user->hasRole($role->value)) {
                $user->syncRoles([$role->value]);
            }

            if ($unit instanceof Unit) {
                $user->units()->syncWithoutDetaching([
                    $unit->getKey() => ['created_by' => null, 'created_at' => now()],
                ]);
            }
        }

        $this->seedExampleRevision($sdit);
        $this->seedClicks();
    }

    private function seedExampleRevision(?Unit $unit): void
    {
        if (! $unit instanceof Unit) {
            return;
        }

        $faq = Faq::query()->where('unit_id', $unit->getKey())->orderBy('sort_order')->first();
        $editor = User::query()->where('email', 'editor.sdit@tiara.test')->first();

        if (! $faq instanceof Faq || ! $editor instanceof User) {
            return;
        }

        $exists = ContentRevision::query()
            ->where('revisable_type', 'faq')
            ->where('revisable_id', $faq->getKey())
            ->where('status', 'submitted')
            ->exists();

        if ($exists) {
            return;
        }

        $faq->answer = $faq->answer.' Kami siap membantu orang tua pada jam kerja.';

        app(SubmitRevision::class)->handle($faq, $editor, note: 'Contoh revisi dari DemoSeeder.');
    }

    private function seedClicks(): void
    {
        if (! Schema::hasTable('spmb_clicks')) {
            return;
        }

        $sources = ['hero', 'header', 'footer'];

        foreach (range(29, 0) as $daysAgo) {
            $day = now()->subDays($daysAgo)->toDateString();

            foreach (Unit::query()->pluck('slug') as $slug) {
                foreach ($sources as $source) {
                    DB::table('spmb_clicks')->updateOrInsert(
                        ['day' => $day, 'unit_slug' => $slug, 'source' => $source, 'utm_source' => ''],
                        ['clicks' => ($daysAgo % 5) + 1],
                    );
                }
            }
        }
    }
}
