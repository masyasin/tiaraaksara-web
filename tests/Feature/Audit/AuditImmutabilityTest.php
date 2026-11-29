<?php

declare(strict_types=1);

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Mockery\MockInterface;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['tiara.audit.hash_key' => 'kunci-audit-uji', 'tiara.security.alert_email' => null]);
});

it('menolak perubahan dan penghapusan audit log', function (): void {
    $log = AuditLog::query()->create([
        'action' => 'auth.login',
        'entity_type' => 'user',
        'entity_id' => 1,
    ]);

    expect(fn () => $log->update(['action' => 'auth.logout']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);

    expect(AuditLog::query()->count())->toBe(1)
        ->and(AuditLog::query()->first()?->action)->toBe('auth.login');
});

it('menyimpan IP hanya sebagai HMAC dan menyertakan request id', function (): void {
    Route::middleware('web')->get('/_audit-probe', function () {
        app(Audit::class)->record('security.probe');

        return response()->noContent();
    });

    /** @var TestCase $this */
    $this->withHeader('X-Request-Id', 'abcdef1234567890')
        ->get('/_audit-probe')
        ->assertNoContent();

    $log = AuditLog::query()->where('action', 'security.probe')->firstOrFail();

    expect($log->ip_hash)->toBe(hash_hmac('sha256', '127.0.0.1', 'kunci-audit-uji'))
        ->and($log->ip_hash)->toHaveLength(64)
        ->and($log->request_id)->toBe('abcdef1234567890')
        ->and($log->user_agent)->not->toBeNull();
});

it('membuang kunci sensitif dari data audit', function (): void {
    app(Audit::class)->record(
        action: 'user.updated',
        entityType: 'user',
        entityId: 7,
        before: ['name' => 'Lama', 'password' => 'rahasia-lama', 'nested' => ['secret' => 'x', 'safe' => 'ok']],
        after: ['name' => 'Baru', 'password' => 'rahasia-baru', 'app_authentication_secret' => 'TOTP'],
    );

    $log = AuditLog::query()->firstOrFail();

    expect($log->before_data)->toBe(['name' => 'Lama', 'nested' => ['safe' => 'ok']])
        ->and($log->after_data)->toBe(['name' => 'Baru']);
});

it('menulis ke kanal log security dan menyimpannya 90 hari', function (): void {
    /** @var LoggerInterface&MockInterface $logger */
    $logger = Mockery::mock(LoggerInterface::class);
    $logger->shouldReceive('info')->once()->with('auth.login', Mockery::type('array'));

    Log::shouldReceive('channel')->with('security')->andReturn($logger);

    app(Audit::class)->record('auth.login', actorId: 3);

    expect(config('logging.channels.security.max_files'))->toBe(90)
        ->and(config('logging.channels.security.level'))->toBe('info');
});
