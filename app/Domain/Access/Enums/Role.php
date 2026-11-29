<?php

declare(strict_types=1);

namespace App\Domain\Access\Enums;

/**
 * 4 role 06 §2 beserta matriks permission 06 §4.
 *
 * Tanda 🔸 pada matriks tetap berarti permission diberikan; batasannya
 * (revisi diajukan, hanya unitnya, four-eyes) ditegakkan oleh Policy dan
 * alur revisi — bukan dengan mencabut permission.
 */
enum Role: string
{
    case SuperAdmin = 'super_admin';
    case AdminYayasan = 'admin_yayasan';
    case AdminUnit = 'admin_unit';
    case EditorKonten = 'editor_konten';

    /**
     * Peringkat delegasi 06 §7.1: super_admin > admin_yayasan > admin_unit
     * > editor_konten.
     */
    public function rank(): int
    {
        return match ($this) {
            self::SuperAdmin => 40,
            self::AdminYayasan => 30,
            self::AdminUnit => 20,
            self::EditorKonten => 10,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::AdminYayasan => 'Admin Yayasan',
            self::AdminUnit => 'Admin Unit',
            self::EditorKonten => 'Editor Konten',
        };
    }

    /**
     * Role yang tidak terikat satu unit (semua unit + konten yayasan).
     */
    public function isYayasanWide(): bool
    {
        return in_array($this, [self::SuperAdmin, self::AdminYayasan], true);
    }

    /**
     * Hanya super_admin yang boleh membuat role ini (06 §7.2).
     */
    public function requiresSuperAdmin(): bool
    {
        return in_array($this, [self::SuperAdmin, self::AdminYayasan], true);
    }

    /**
     * Matriks permission 06 §4 untuk role ini.
     *
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::AdminYayasan => [
                Permission::DashboardView,
                Permission::ContentView,
                Permission::ContentCreate,
                Permission::ContentUpdate,
                Permission::ContentDelete,
                Permission::ContentPublish,
                Permission::SettingView,
                Permission::SettingUpdate,
                Permission::RedirectManage,
                Permission::UserView,
                Permission::UserCreate,
                Permission::UserUpdate,
                Permission::RoleView,
                Permission::AuditView,
            ],
            self::AdminUnit => [
                Permission::DashboardView,
                Permission::ContentView,
                Permission::ContentCreate,
                Permission::ContentUpdate,
                Permission::ContentDelete,
                Permission::ContentPublish,
                Permission::SettingView,
                Permission::SettingUpdate,
                Permission::UserView,
                Permission::UserCreate,
                Permission::UserUpdate,
                Permission::AuditView,
            ],
            self::EditorKonten => [
                Permission::DashboardView,
                Permission::ContentView,
                Permission::ContentCreate,
                Permission::ContentUpdate,
                Permission::ContentDelete,
            ],
        };
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return array_map(
            static fn (Permission $permission): string => $permission->value,
            $this->permissions(),
        );
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::cases());
    }
}
