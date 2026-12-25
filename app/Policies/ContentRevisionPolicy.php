<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Access\Enums\Permission;
use App\Domain\Access\Support\RevisionScopeGuard;
use App\Domain\Content\Models\ContentRevision;
use App\Domain\Content\Models\SiteSetting;
use App\Models\User;

/**
 * Antrean persetujuan (05 §2 Resource `RevisionResource`, FR-022, FR-023).
 *
 * `content.view` melihat (miliknya sendiri bila bukan peninjau unit itu);
 * `content.publish` meninjau (setujui/tolak/pulihkan) dalam scope-nya
 * (06 §1.3, §6). Daftar yang ditampilkan Resource juga dibatasi query di
 * `RevisionResource::getEloquentQuery()`; Policy tetap diperiksa per baris
 * (06 §1.6 "UI hanya menyembunyikan").
 */
final class ContentRevisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ContentView->value);
    }

    public function view(User $user, ContentRevision $revision): bool
    {
        if (! $user->can(Permission::ContentView->value)) {
            return false;
        }

        if ((int) $revision->submitted_by === (int) $user->getKey()) {
            return true;
        }

        return $this->inUnitScope($user, $revision);
    }

    /**
     * Setujui, tolak, atau pulihkan (06 §6). Four-eyes (BR-003) ditegakkan
     * di Action, bukan di sini, karena syaratnya tergantung pengaju revisi
     * tertentu — bukan sesuatu yang Policy bisa putuskan tanpa revisinya.
     */
    public function review(User $user, ContentRevision $revision): bool
    {
        if (! $user->can(Permission::ContentPublish->value) || ! RevisionScopeGuard::allows($user, $revision)) {
            return false;
        }

        if (SiteSetting::fourEyesEnabled() && (int) $revision->submitted_by === (int) $user->getKey()) {
            return false;
        }

        return true;
    }

    private function inUnitScope(User $user, ContentRevision $revision): bool
    {
        if ($revision->unit_id === null) {
            return $user->all_units;
        }

        return $user->inScope($revision->unit_id);
    }
}
