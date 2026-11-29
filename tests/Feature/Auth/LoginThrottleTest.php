<?php

declare(strict_types=1);

use App\Domain\Access\Support\LoginLockout;
use App\Filament\Pages\Auth\Login;
use App\Models\User;
use App\Notifications\LoginLocked;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    /** @var TestCase $this */
    $this->disableVite();
});

it('mengunci 15 menit setelah 10 gagal dalam satu jam dan mengirim alert', function (): void {
    Notification::fake();

    $user = User::factory()->create(['must_change_password' => false]);

    for ($attempt = 0; $attempt < LoginLockout::MAX_ATTEMPTS; $attempt++) {
        LoginLockout::recordFailure($user->email);
    }

    expect(LoginLockout::isLocked($user->email))->toBeTrue()
        ->and(LoginLockout::secondsRemaining($user->email))->toBeGreaterThan(800);

    Notification::assertSentTo($user, LoginLocked::class);

    /** @var TestCase $this */
    $this->travel(16)->minutes();

    expect(LoginLockout::isLocked($user->email))->toBeFalse();
});

it('menolak login saat akun terkunci tanpa memeriksa kredensial', function (): void {
    Notification::fake();

    $user = User::factory()->create(['must_change_password' => false]);

    for ($attempt = 0; $attempt < LoginLockout::MAX_ATTEMPTS; $attempt++) {
        LoginLockout::recordFailure($user->email);
    }

    Livewire::test(Login::class)
        ->fillForm([
            'email' => $user->email,
            'password' => 'password',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    /** @var TestCase $this */
    $this->assertGuest();
});

it('memakai pesan gagal yang sama untuk email tidak dikenal', function (): void {
    Livewire::test(Login::class)
        ->fillForm([
            'email' => 'tidak-ada@example.com',
            'password' => 'password',
        ])
        ->call('authenticate')
        ->assertHasErrors(['data.email' => __('filament-panels::auth/pages/login.messages.failed')]);

    /** @var TestCase $this */
    $this->assertGuest();
});
