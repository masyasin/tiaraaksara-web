<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Permission;
use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Actions\RecordSpmbStatusChange;
use App\Domain\Content\Enums\SpmbClosedBehavior;
use App\Domain\Content\Enums\SpmbStatus;
use App\Domain\Content\Models\SiteSetting;
use App\Models\Unit;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Pengaturan SPMB (05 §2 `Page SpmbSettings`, FR-012, FR-024, BR-001, BR-002).
 *
 * Dua bagian dengan izin berbeda (05 §2): bagian global (`site_settings`)
 * butuh `setting.update` **dan** `all_units`; bagian status & label per
 * unit butuh `content.publish` dan unit itu dalam scope pengguna — bukan
 * `content.update` saja, karena `spmb_status` adalah kolom `units` yang
 * ikut mesin revisi (ADR-005/BR-003); lihat `canEditUnit()`.
 *
 * @property-read Schema $globalForm
 * @property-read Schema $unitsForm
 */
final class SpmbSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Pengaturan SPMB';

    protected static ?string $title = 'Pengaturan SPMB';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Pengaturan;

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.spmb-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $globalData = [];

    /**
     * @var array<string, mixed>|null
     */
    public ?array $unitsFormData = [];

    /**
     * Unit dalam scope pengguna, untuk membangun bagian per-unit dan untuk
     * diperiksa langsung di uji (`$component->get('unitsData')`).
     *
     * @var array<int, Unit>
     */
    public array $unitsData = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->can(Permission::SettingView->value) || $user->can(Permission::ContentView->value));
    }

    private static function canEditGlobal(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->can(Permission::SettingUpdate->value)
            && $user->all_units;
    }

    /**
     * `content.publish`, bukan `content.update` saja: `spmb_status` adalah
     * kolom `units` yang ikut mesin revisi (ADR-005/BR-003) — penyimpanan
     * langsung di halaman ini hanya untuk peran yang sudah menyimpan
     * langsung di `UnitResource` juga (penerbit dalam scope-nya). Non-
     * penerbit mengubah status lewat `UnitResource` seperti bidang lain,
     * agar tetap lewat alur ajukan/setujui, bukan jalur pintas di sini.
     */
    private static function canEditUnit(Unit $unit): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->can(Permission::ContentPublish->value)
            && $user->inScope($unit->getKey());
    }

    public function mount(): void
    {
        $this->globalForm->fill([
            'base_url' => (string) SiteSetting::get(SiteSetting::SPMB_BASE_URL, config('tiara.spmb.base_url')),
            'allowed_hosts' => implode(', ', (array) SiteSetting::get(SiteSetting::SPMB_ALLOWED_HOSTS, config('tiara.spmb.allowed_hosts'))),
            'closed_behavior' => (string) SiteSetting::get(SiteSetting::SPMB_CLOSED_BEHAVIOR, SpmbClosedBehavior::Whatsapp->value),
            'steps' => (array) SiteSetting::get(SiteSetting::SPMB_STEPS, SiteSetting::DEFAULT_SPMB_STEPS),
        ]);

        $user = Auth::user();
        $unitIds = $user instanceof User ? $user->scopeUnitIds() : [];

        $this->unitsData = Unit::query()
            ->whereKey($unitIds)
            ->orderBy('sort_order')
            ->get()
            ->keyBy(fn (Unit $unit): int => (int) $unit->getKey())
            ->all();

        $this->unitsForm->fill([
            'units' => collect($this->unitsData)
                ->mapWithKeys(fn (Unit $unit): array => [
                    $unit->getKey() => [
                        'spmb_status' => $unit->getAttribute('spmb_status'),
                        'spmb_period_label' => $unit->getAttribute('spmb_period_label'),
                    ],
                ])
                ->all(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('globalForm'),
            EmbeddedSchema::make('unitsForm'),
        ]);
    }

    public function globalForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pengaturan global')
                    ->description('Hanya pemegang akses seluruh unit yang dapat mengubah bagian ini.')
                    ->schema([
                        TextInput::make('base_url')
                            ->label('URL SPMB global')
                            ->required()
                            ->url()
                            ->columnSpanFull(),
                        TextInput::make('allowed_hosts')
                            ->label('Allowlist host (pisahkan dengan koma)')
                            ->required()
                            ->columnSpanFull(),
                        Select::make('closed_behavior')
                            ->label('Perilaku saat SPMB ditutup')
                            ->options(SpmbClosedBehavior::options())
                            ->required()
                            ->native(false),
                        Repeater::make('steps')
                            ->label('Langkah pendaftaran')
                            ->helperText('Tampil berurutan di panel SPMB beranda dan halaman Informasi SPMB (1–6 langkah).')
                            ->simple(
                                TextInput::make('step')->label('Langkah')->required()->maxLength(80),
                            )
                            ->required()
                            ->minItems(1)
                            ->maxItems(6)
                            ->reorderable()
                            ->addActionLabel('Tambah langkah')
                            ->columnSpanFull(),
                    ]),
            ])
            ->disabled(! self::canEditGlobal())
            ->statePath('globalData');
    }

    public function unitsForm(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Status SPMB per unit')
                    ->schema(collect($this->unitsData)
                        ->map(fn (Unit $unit): Grid => Grid::make(2)
                            ->schema([
                                Select::make("units.{$unit->getKey()}.spmb_status")
                                    ->label($unit->getAttribute('short_name').' — Status')
                                    ->options(SpmbStatus::options())
                                    ->required()
                                    ->disabled(! self::canEditUnit($unit))
                                    ->native(false),
                                TextInput::make("units.{$unit->getKey()}.spmb_period_label")
                                    ->label('Label periode')
                                    ->maxLength(80)
                                    ->disabled(! self::canEditUnit($unit)),
                            ]))
                        ->all()),
            ])
            ->statePath('unitsFormData');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveGlobalAction')
                ->label('Simpan pengaturan global')
                ->visible(fn (): bool => self::canEditGlobal())
                ->action('saveGlobal'),
            Action::make('saveUnitsAction')
                ->label('Simpan status unit')
                ->color('gray')
                ->action('saveUnits'),
        ];
    }

    public function saveGlobal(): void
    {
        abort_unless(self::canEditGlobal(), 403);

        /** @var array<string, mixed> $data */
        $data = $this->globalForm->getState();
        $userId = Auth::id() === null ? null : (int) Auth::id();

        $hosts = array_values(array_filter(array_map('trim', explode(',', (string) $data['allowed_hosts']))));
        $baseUrl = (string) $data['base_url'];
        $host = parse_url($baseUrl, PHP_URL_HOST);
        $scheme = parse_url($baseUrl, PHP_URL_SCHEME);

        if ($scheme !== 'https' || ! is_string($host) || ! in_array($host, $hosts, true)) {
            throw ValidationException::withMessages([
                'globalData.base_url' => 'URL SPMB global harus https dan host-nya termasuk dalam allowlist yang disimpan (SEC-012).',
            ]);
        }

        $changes = SiteSetting::setMany([
            SiteSetting::SPMB_BASE_URL => $baseUrl,
            SiteSetting::SPMB_ALLOWED_HOSTS => $hosts,
            SiteSetting::SPMB_CLOSED_BEHAVIOR => (string) $data['closed_behavior'],
            SiteSetting::SPMB_STEPS => array_values(array_map('strval', (array) $data['steps'])),
        ], $userId);

        if ($changes['after'] !== []) {
            app(Audit::class)->record(
                'spmb.updated',
                actorId: $userId,
                entityType: 'site_setting',
                before: $changes['before'],
                after: $changes['after'],
            );
        }

        Notification::make()->title('Pengaturan SPMB global disimpan.')->success()->send();
    }

    public function saveUnits(): void
    {
        /** @var array<string, mixed> $data */
        $data = $this->unitsForm->getState();
        $units = is_array($data['units'] ?? null) ? $data['units'] : [];
        $userId = Auth::id();

        foreach ($units as $unitId => $fields) {
            $unit = $this->unitsData[(int) $unitId] ?? null;

            if (! $unit instanceof Unit || ! self::canEditUnit($unit) || ! is_array($fields)) {
                continue;
            }

            $before = RecordSpmbStatusChange::snapshot($unit);

            $unit->forceFill([
                'spmb_status' => $fields['spmb_status'],
                'spmb_period_label' => $fields['spmb_period_label'] ?? null,
            ]);

            if (! $unit->isDirty()) {
                continue;
            }

            // Naikkan `lock_version` agar form atau revisi lama tidak menimpa (BR-006).
            $unit->forceFill([
                'lock_version' => (int) $unit->getAttribute('lock_version') + 1,
                'updated_by' => $userId,
            ])->save();

            app(RecordSpmbStatusChange::class)->handle($unit, $before, $userId === null ? null : (int) $userId);
        }

        Notification::make()->title('Status SPMB unit disimpan.')->success()->send();
    }
}
