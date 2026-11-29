<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Models\Unit;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Page as FilamentPage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/**
 * True bila halaman mendefinisikan canAccess() sendiri (bukan warisan
 * bawaan Filament yang selalu mengizinkan).
 */
function pageHasOwnGate(string $page): bool
{
    $reflection = new ReflectionClass($page);

    if (! $reflection->hasMethod('canAccess')) {
        return false;
    }

    $file = $reflection->getMethod('canAccess')->getFileName();

    if ($file === false) {
        return false;
    }

    return ! str_contains(str_replace('\\', '/', $file), '/vendor/');
}

it('memastikan setiap Resource punya Policy', function (): void {
    $missing = [];

    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        if (Gate::getPolicyFor($resource::getModel()) === null) {
            $missing[] = $resource;
        }
    }

    expect($missing)->toBe([], 'Resource tanpa Policy: '.implode(', ', $missing));
});

it('memastikan setiap Page punya canAccess()', function (): void {
    $missing = [];

    foreach (Filament::getPanel('admin')->getPages() as $page) {
        if (! pageHasOwnGate($page)) {
            $missing[] = $page;
        }
    }

    // Daftar pengecualian eksplisit kosong (06 §8): semua halaman panel
    // wajib punya gate sendiri.
    expect($missing)->toBe([], 'Page tanpa canAccess(): '.implode(', ', $missing));
});

it('mendeteksi Resource dan Page tanpa otorisasi', function (): void {
    expect(pageHasOwnGate(Dashboard::class))->toBeTrue()
        ->and(pageHasOwnGate(FilamentPage::class))->toBeFalse()
        ->and(Gate::getPolicyFor(Unit::class))->not->toBeNull()
        ->and(Gate::getPolicyFor(User::class))->not->toBeNull()
        ->and(Gate::getPolicyFor(UnprotectedPanelModel::class))->toBeNull();
});

final class UnprotectedPanelModel extends Model
{
    protected $table = 'users';
}
