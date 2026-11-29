<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Domain\Content\Actions\ApproveRevision;
use App\Domain\Content\Actions\RejectRevision;
use App\Domain\Content\Actions\RollbackRevision;
use App\Domain\Content\Actions\SubmitRevision;
use App\Domain\Content\Enums\RevisionStatus;
use App\Domain\Content\Exceptions\RevisionException;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\SiteSetting;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

/**
 * Unit + sepasang pengguna (pengaju & peninjau) dalam scope unit itu.
 *
 * @return array{unit: Unit, editor: User, reviewer: User}
 */
function revisiActors(): array
{
    $unit = Unit::factory()->create(['slug' => 'sdit']);

    return [
        'unit' => $unit,
        'editor' => userWithRole(Role::EditorKonten, $unit),
        'reviewer' => userWithRole(Role::AdminUnit, $unit),
    ];
}

beforeEach(function (): void {
    /** @var TestCase $this */
    $this->seed(AccessSeeder::class);
});

/**
 * Kriteria 1: editor mengubah FAQ SDIT → revisi `submitted` dibuat dan FAQ
 * di situs **tidak berubah**.
 */
test('editor mengajukan revisi tanpa mengubah konten terbit', function (): void {
    ['unit' => $unit, 'editor' => $editor] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create([
        'question' => 'Jam belajar SDIT?',
        'answer' => 'Pukul 07.00 sampai 14.00.',
        'lock_version' => 3,
    ]);

    $faq->answer = 'Pukul 07.00 sampai 15.00.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    expect($revision->status)->toBe(RevisionStatus::Submitted)
        ->and($revision->revisable_type)->toBe('faq')
        ->and($revision->revisable_id)->toBe($faq->getKey())
        ->and($revision->unit_id)->toBe($unit->getKey())
        ->and($revision->base_lock_version)->toBe(3)
        ->and($revision->snapshotData()['attributes']['answer'])->toBe('Pukul 07.00 sampai 15.00.');

    // Situs belum berubah (BR-010: revisi submitted tidak menyentuh tabel konten).
    expect($faq->fresh()->answer)->toBe('Pukul 07.00 sampai 14.00.');
});

test('mengajukan ulang memperbarui revisi yang sama, bukan membuat duplikat', function (): void {
    ['unit' => $unit, 'editor' => $editor] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $submit = app(SubmitRevision::class);

    $first = $submit->handle($faq, $editor);

    $faq->question = 'Pertanyaan yang diubah lagi?';
    $second = $submit->handle($faq, $editor);

    expect($second->getKey())->toBe($first->getKey())
        ->and(ContentRevision::query()->count())->toBe(1);
});

/**
 * Kriteria 2: dua revisi untuk entitas sama; satu disetujui → yang lain
 * `superseded`.
 */
test('revisi lain untuk entitas sama menjadi superseded', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create(['answer' => 'Lama.']);

    $faq->answer = 'Usulan A.';
    $revisionA = app(SubmitRevision::class)->handle($faq, $editor);

    $secondEditor = userWithRole(Role::EditorKonten, $unit);
    $faq->answer = 'Usulan B.';
    $revisionB = app(SubmitRevision::class)->handle($faq, $secondEditor);

    app(ApproveRevision::class)->handle($revisionA, $reviewer);

    expect($revisionA->fresh()->status)->toBe(RevisionStatus::Approved)
        ->and($revisionB->fresh()->status)->toBe(RevisionStatus::Superseded)
        ->and($faq->fresh()->answer)->toBe('Usulan A.')
        ->and($faq->fresh()->lock_version)->toBe(2);
});

/**
 * Kriteria 3: konten berubah setelah revisi dibuat → persetujuan gagal
 * dengan konflik **tanpa** perubahan data (BR-006).
 */
test('persetujuan gagal konflik bila konten sudah berubah', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create([
        'answer' => 'Versi awal.',
        'lock_version' => 1,
    ]);

    $faq->answer = 'Usulan editor.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    // Orang lain menyimpan langsung (lock_version naik).
    $faq->fresh()->forceFill(['answer' => 'Diubah orang lain.', 'lock_version' => 2])->save();

    expect(fn () => app(ApproveRevision::class)->handle($revision, $reviewer))
        ->toThrow(RevisionException::class, 'Konten sudah diubah orang lain');

    expect($faq->fresh()->answer)->toBe('Diubah orang lain.')
        ->and($faq->fresh()->lock_version)->toBe(2)
        ->and($revision->fresh()->status)->toBe(RevisionStatus::Submitted);
});

test('peninjau tidak dapat menyetujui revisi yang sudah diproses', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    app(RejectRevision::class)->handle($revision, $reviewer, 'Belum sesuai kaidah.');

    expect(fn () => app(ApproveRevision::class)->handle($revision->fresh(), $reviewer))
        ->toThrow(RevisionException::class);
});

/**
 * BR-003 four-eyes.
 */
test('four-eyes mencegah admin menyetujui revisinya sendiri', function (): void {
    ['unit' => $unit, 'reviewer' => $reviewer] = revisiActors();

    SiteSetting::query()->create([
        'unit_id' => null,
        'setting_key' => SiteSetting::FOUR_EYES,
        'value' => true,
    ]);

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan admin.';

    $revision = app(SubmitRevision::class)->handle($faq, $reviewer);

    expect(fn () => app(ApproveRevision::class)->handle($revision, $reviewer))
        ->toThrow(RevisionException::class, 'four-eyes');

    expect($faq->fresh()->answer)->not->toBe('Usulan admin.');
});

test('four-eyes tidak aktif: admin boleh menyetujui revisinya sendiri', function (): void {
    ['unit' => $unit, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan admin.';

    $revision = app(SubmitRevision::class)->handle($faq, $reviewer);
    app(ApproveRevision::class)->handle($revision, $reviewer);

    expect($faq->fresh()->answer)->toBe('Usulan admin.');
});

test('penolakan wajib alasan minimal 5 karakter', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    expect(fn () => app(RejectRevision::class)->handle($revision, $reviewer, 'no'))
        ->toThrow(RevisionException::class);
});

test('penolakan menyimpan alasan dan tidak mengubah konten', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create(['answer' => 'Asli.']);
    $faq->answer = 'Usulan.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    app(RejectRevision::class)->handle($revision, $reviewer, 'Belum sesuai panduan yayasan.');

    expect($revision->fresh()->status)->toBe(RevisionStatus::Rejected)
        ->and($revision->fresh()->review_note)->toBe('Belum sesuai panduan yayasan.')
        ->and($faq->fresh()->answer)->toBe('Asli.');
});

/**
 * BR-003: rollback = revisi baru dari snapshot lama, langsung disetujui.
 *
 * Snapshot sebuah revisi memuat keadaan konten **saat diajukan**. Alur nyata:
 * revisi pertama menyimpan "Versi 1." lalu disetujui; revisi kedua mengubah
 * ke "Versi 2." lalu disetujui; rollback ke revisi pertama mengembalikan
 * "Versi 1." sebagai revisi `rollback` baru yang langsung `approved`.
 */
test('rollback memulihkan snapshot lama sebagai revisi baru', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->create(['answer' => 'Versi 0.']);

    // Revisi 1: menyimpan keadaan "Versi 1."
    $faq->answer = 'Versi 1.';
    $first = app(SubmitRevision::class)->handle($faq, $editor);
    app(ApproveRevision::class)->handle($first, $reviewer);

    expect($faq->fresh()->answer)->toBe('Versi 1.');

    // Revisi 2: mengubah ke "Versi 2."
    $faq->answer = 'Versi 2.';
    $second = app(SubmitRevision::class)->handle($faq, $editor);
    app(ApproveRevision::class)->handle($second, $reviewer);

    expect($faq->fresh()->answer)->toBe('Versi 2.');

    $restored = app(RollbackRevision::class)->handle($first->fresh(), $reviewer);

    expect($restored->status)->toBe(RevisionStatus::Approved)
        ->and($restored->action->value)->toBe('rollback')
        ->and($faq->fresh()->answer)->toBe('Versi 1.');

    // Riwayat append-only: kedua revisi asal tetap ada.
    expect(ContentRevision::query()->whereKey($first->getKey())->exists())->toBeTrue()
        ->and(ContentRevision::query()->whereKey($second->getKey())->exists())->toBeTrue();
});

/**
 * Kriteria: revisi `submitted` tidak boleh menaikkan `content_version`
 * (BR-010) — cache halaman tidak boleh dibuang.
 */
test('revisi submitted tidak menyentuh cache halaman', function (): void {
    ['unit' => $unit, 'editor' => $editor] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan.';

    $before = cache()->get('content_version');

    app(SubmitRevision::class)->handle($faq, $editor);

    expect(cache()->get('content_version'))->toBe($before);
});

test('audit mencatat setiap transisi', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);
    app(RejectRevision::class)->handle($revision, $reviewer, 'Perlu perbaikan kecil.');

    $actions = DB::table('audit_logs')->pluck('action')->all();

    expect($actions)->toContain('content.submitted')
        ->and($actions)->toContain('content.rejected');
});

test('notifikasi database terkirim ke peninjau dan pengaju', function (): void {
    ['unit' => $unit, 'editor' => $editor, 'reviewer' => $reviewer] = revisiActors();

    $faq = Faq::factory()->forUnit($unit)->published()->create();
    $faq->answer = 'Usulan.';
    $revision = app(SubmitRevision::class)->handle($faq, $editor);

    expect($reviewer->fresh()->notifications()->count())->toBeGreaterThan(0)
        ->and($reviewer->fresh()->notifications()->first()?->data['format'])->toBe('filament');

    app(ApproveRevision::class)->handle($revision, $reviewer);

    expect($editor->fresh()->notifications()->count())->toBeGreaterThan(0);
});

function userWithRole(Role $role, Unit $unit): User
{
    /** @var User $user */
    $user = User::factory()->create([
        'status' => 'active',
        'all_units' => false,
        'must_change_password' => false,
    ]);
    $user->assignRole($role->value);
    // `user_units` mewajibkan created_by dan created_at (04 §5.2).
    $user->units()->attach($unit->getKey(), ['created_by' => null, 'created_at' => now()]);

    return $user;
}
