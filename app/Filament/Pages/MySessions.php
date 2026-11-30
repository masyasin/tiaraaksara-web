<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Audit\Services\Audit;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Sesi aktif milik pengguna sendiri (05 §2, FR-031, SEC-024). Pencabutan
 * sesi pengguna lain ada di aksi "Cabut sesi" `UserResource` (admin
 * berwenang), bukan di halaman ini.
 */
final class MySessions extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedComputerDesktop;

    protected static ?string $navigationLabel = 'Sesi Saya';

    protected static ?string $title = 'Sesi Aktif';

    protected static string|\UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.pages.my-sessions';

    public static function canAccess(): bool
    {
        return Auth::check();
    }

    /**
     * @return list<array{id: string, ip_address: ?string, user_agent: ?string, last_activity: Carbon, is_current: bool}>
     */
    public function sessions(): array
    {
        $currentId = session()->getId();

        return DB::table('sessions')
            ->where('user_id', Auth::id())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $row): array => [
                'id' => (string) $row->id,
                'ip_address' => $row->ip_address,
                'user_agent' => $row->user_agent,
                'last_activity' => Carbon::createFromTimestamp($row->last_activity),
                'is_current' => $row->id === $currentId,
            ])
            ->all();
    }

    public function revoke(string $sessionId): void
    {
        if ($sessionId === session()->getId()) {
            Notification::make()->title('Tidak dapat mencabut sesi yang sedang digunakan.')->danger()->send();

            return;
        }

        $removed = DB::table('sessions')
            ->where('user_id', Auth::id())
            ->where('id', $sessionId)
            ->delete();

        if ($removed > 0) {
            app(Audit::class)->record(
                action: 'user.sessions_revoked',
                actorId: Auth::id(),
                entityType: 'user',
                entityId: Auth::id(),
                after: ['count' => 1],
            );

            Notification::make()->title('Sesi dicabut.')->success()->send();
        }
    }

    public function revokeOthers(): void
    {
        $currentId = session()->getId();

        $removed = DB::table('sessions')
            ->where('user_id', Auth::id())
            ->where('id', '!=', $currentId)
            ->delete();

        app(Audit::class)->record(
            action: 'user.sessions_revoked',
            actorId: Auth::id(),
            entityType: 'user',
            entityId: Auth::id(),
            after: ['count' => $removed],
        );

        Notification::make()->title("Mencabut {$removed} sesi lain.")->success()->send();
    }
}
