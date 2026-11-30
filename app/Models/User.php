<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Access\Enums\Role;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\Email\Concerns\InteractsWithEmailAuthentication;
use Filament\Auth\MultiFactor\Email\Contracts\HasEmailAuthentication;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'is_vendor', 'updated_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasEmailAuthentication
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use InteractsWithEmailAuthentication;
    use Notifiable;
    use SoftDeletes;

    /**
     * Cache scope unit per instance agar pengecekan Policy pada satu request
     * tidak mengulang query.
     *
     * @var list<int>|null
     */
    private ?array $unitIdScope = null;

    /**
     * Akun nonaktif tidak boleh memakai panel, meskipun sesinya masih hidup.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->isActive();
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * @return BelongsToMany<Unit, $this>
     */
    public function units(): BelongsToMany
    {
        // Pivot `user_units` hanya punya created_at (04 §5.1); waktunya diisi
        // pemanggil, bukan otomatis oleh Eloquent.
        return $this->belongsToMany(Unit::class, 'user_units')
            ->withPivot('created_by');
    }

    /**
     * Daftar id unit dalam scope pengguna (06 §1.3). `all_units` berarti
     * seluruh unit aktif maupun tidak, karena konten historis tetap diakses.
     *
     * @return list<int>
     */
    public function scopeUnitIds(): array
    {
        if ($this->unitIdScope !== null) {
            return $this->unitIdScope;
        }

        $ids = $this->all_units
            ? Unit::query()->orderBy('id')->pluck('id')->all()
            : $this->units()->orderBy('units.id')->pluck('units.id')->all();

        return $this->unitIdScope = array_values(array_map(static fn (mixed $id): int => (int) $id, $ids));
    }

    /**
     * Buang cache scope setelah role/keanggotaan unit berubah.
     */
    public function flushScopeCache(): void
    {
        $this->unitIdScope = null;
    }

    /**
     * Scope unit 06 §1.3–§1.4: `null` mewakili konten yayasan dan hanya
     * boleh diakses pemegang `all_units`.
     */
    public function inScope(?int $unitId): bool
    {
        if ($unitId === null) {
            return $this->all_units;
        }

        return in_array($unitId, $this->scopeUnitIds(), true);
    }

    /**
     * Role dengan peringkat tertinggi (06 §7.1). `null` bila pengguna belum
     * diberi role apa pun.
     */
    public function highestRole(): ?Role
    {
        $highest = null;

        foreach ($this->getRoleNames() as $name) {
            $role = Role::tryFrom($name);

            if ($role === null) {
                continue;
            }

            if ($highest === null || $role->rank() > $highest->rank()) {
                $highest = $role;
            }
        }

        return $highest;
    }

    /**
     * Password yang berubah (profil atau reset) menyelesaikan kewajiban
     * ganti password pertama. Sesi lain diputus oleh AuthenticateSession.
     */
    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (blank($user->public_id)) {
                $user->public_id = (string) Str::ulid();
            }
        });

        static::updating(function (User $user): void {
            if ($user->isDirty('password')) {
                $user->must_change_password = false;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => 'string',
            'all_units' => 'boolean',
            'is_vendor' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }
}
