<?php

declare(strict_types=1);

use App\Domain\Access\Enums\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('menjalankan snippet super admin pertama persis seperti tertulis di panduan', function (): void {
    (new AccessSeeder)->run();

    $guide = (string) file_get_contents(base_path('deploy/INSTALL-cPanel.md'));

    expect(preg_match('/```php\R(.*?)```/s', $guide, $block))->toBe(1);

    $code = strtr($block[1], [
        '<nama>' => 'Admin Uji',
        '<email>' => 'admin.pertama@example.test',
        '<sandi sementara>' => 'Sandi-Sementara-Uji-2026',
    ]);

    // eval hanya untuk uji: isinya blok kode dari dokumen di repo ini, tanpa
    // masukan luar. Tujuannya agar panduan tidak bisa melenceng dari model.
    eval($code);

    $user = User::query()->where('email', 'admin.pertama@example.test')->firstOrFail();

    expect($user->public_id)->not->toBeEmpty();
    expect($user->all_units)->toBeTrue();
    expect($user->must_change_password)->toBeTrue();
    expect($user->isActive())->toBeTrue();
    expect($user->hasRole(Role::SuperAdmin->value))->toBeTrue();
    expect(Hash::check('Sandi-Sementara-Uji-2026', $user->password))->toBeTrue();
});
