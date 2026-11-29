<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

uses(RefreshDatabase::class);

it('menolak password yang tidak memenuhi SEC-004', function (): void {
    $validator = Validator::make(
        ['password' => 'pendek1'],
        ['password' => Password::default()],
    );

    expect($validator->fails())->toBeTrue();
});

it('menerima password kuat yang tidak bocor', function (): void {
    Http::fake(['*' => Http::response('', 200)]);

    $validator = Validator::make(
        ['password' => 'TiaraAksara2026'],
        ['password' => Password::default()],
    );

    expect($validator->passes())->toBeTrue();
});

it('menolak password yang ada di kebocoran publik', function (): void {
    $password = 'TiaraAksara2026';
    $hash = strtoupper(sha1($password));

    Http::fake([
        '*' => Http::response(substr($hash, 5).':12', 200),
    ]);

    $validator = Validator::make(
        ['password' => $password],
        ['password' => Password::default()],
    );

    expect($validator->fails())->toBeTrue();
});

it('menyelesaikan kewajiban ganti password saat password berubah', function (): void {
    $user = User::factory()->create();

    expect($user->must_change_password)->toBeTrue();

    $user->password = 'PasswordBaru2026';
    $user->save();

    expect($user->fresh()->must_change_password)->toBeFalse();
});
