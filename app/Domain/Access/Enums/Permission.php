<?php

declare(strict_types=1);

namespace App\Domain\Access\Enums;

/**
 * 15 permission 06 §3. Nilai string dipakai langsung sebagai nama permission
 * Spatie (`guard_name = web`) sehingga tidak perlu tabel pemetaan tambahan.
 *
 * Permission menjawab "boleh melakukan apa"; scope unit diuji terpisah di
 * Policy (ADR-003, 06 §1.2).
 */
enum Permission: string
{
    case DashboardView = 'dashboard.view';

    case ContentView = 'content.view';
    case ContentCreate = 'content.create';
    case ContentUpdate = 'content.update';
    case ContentDelete = 'content.delete';
    case ContentPublish = 'content.publish';

    case SettingView = 'setting.view';
    case SettingUpdate = 'setting.update';

    case RedirectManage = 'redirect.manage';

    case UserView = 'user.view';
    case UserCreate = 'user.create';
    case UserUpdate = 'user.update';
    case UserDelete = 'user.delete';

    case RoleView = 'role.view';
    case AuditView = 'audit.view';

    public function label(): string
    {
        return match ($this) {
            self::DashboardView => 'Melihat dashboard',
            self::ContentView => 'Melihat daftar & form konten',
            self::ContentCreate => 'Membuat konten',
            self::ContentUpdate => 'Mengubah konten',
            self::ContentDelete => 'Menghapus/mengarsipkan konten',
            self::ContentPublish => 'Menerbitkan & menyetujui revisi',
            self::SettingView => 'Melihat pengaturan situs',
            self::SettingUpdate => 'Mengubah pengaturan situs',
            self::RedirectManage => 'Mengelola pengalihan URL',
            self::UserView => 'Melihat pengguna',
            self::UserCreate => 'Membuat pengguna',
            self::UserUpdate => 'Mengubah pengguna',
            self::UserDelete => 'Menghapus pengguna',
            self::RoleView => 'Melihat matriks peran',
            self::AuditView => 'Melihat log aktivitas',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $permission): string => $permission->value, self::cases());
    }
}
