<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\PostStatus;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Post;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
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
            // DatabaseSeeder memakai WithoutModelEvents — public_id (dibuat
            // via User::creating()) perlu diisi manual di sini.
            $user = User::query()->firstOrNew(['email' => $email]);

            if (! $user->exists) {
                $user->public_id = (string) Str::ulid();
            }

            $user->fill([
                'name' => $name,
                'password' => Hash::make(self::PASSWORD),
                'status' => 'active',
                'all_units' => $role->isYayasanWide(),
                'must_change_password' => false,
                'email_verified_at' => now(),
            ])->save();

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
        $this->seedExamplePosts($sdit, $tkit);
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

    /**
     * Berita demo agar widget "Berita terbaru" (T-022) dan `PostResource`
     * tidak kosong di local/staging tanpa menjalankan `PrototypeContentSeeder`
     * (yang perlu `data/prototype.json` + foto). Dilewati bila sudah ada
     * berita sama sekali — mis. `PrototypeContentSeeder` sudah jalan lebih
     * dulu di `DatabaseSeeder` — supaya tidak dobel.
     */
    private function seedExamplePosts(?Unit $sdit, ?Unit $tkit): void
    {
        if (Post::query()->exists()) {
            return;
        }

        $posts = [
            ['title' => 'Pendaftaran Santri Baru Tahun Ajaran Mendatang Resmi Dibuka', 'unit' => $sdit, 'daysAgo' => 1],
            ['title' => 'Siswa Raih Juara Olimpiade Sains Tingkat Kota', 'unit' => $sdit, 'daysAgo' => 5],
            ['title' => 'Kegiatan Belajar Sambil Bermain di Semester Ini', 'unit' => $tkit, 'daysAgo' => 9],
        ];

        foreach ($posts as $row) {
            $unit = $row['unit'];

            if (! $unit instanceof Unit) {
                continue;
            }

            $post = Post::query()->create([
                // DatabaseSeeder memakai WithoutModelEvents — public_id
                // (dibuat via Post::creating()) perlu diisi manual di sini.
                'public_id' => (string) Str::ulid(),
                'title' => $row['title'],
                'excerpt' => 'Berita contoh dari DemoSeeder untuk menguji tampilan daftar & widget dashboard.',
                'body_html' => '<p>Ini adalah berita contoh yang dibuat otomatis oleh <strong>DemoSeeder</strong> untuk kebutuhan pengujian tampilan di local/staging.</p>',
                'status' => PostStatus::Published->value,
                'published_at' => now()->subDays($row['daysAgo']),
                'lock_version' => 1,
            ]);

            $post->units()->sync([$unit->getKey()]);
        }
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
