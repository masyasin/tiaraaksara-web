<?php

declare(strict_types=1);

namespace App\Filament\Resources\Faqs\Schemas;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PublishStatus;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

/**
 * Form FAQ (05 §3.2). Pilihan unit dibatasi scope pengguna (BR-014); FAQ
 * umum hanya bisa dipilih pemegang `all_units`.
 */
final class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('unit_id')
                    ->label('Unit')
                    ->options(fn (): array => UnitScopeOptions::labels())
                    ->placeholder('Umum (portal)')
                    ->helperText(self::unitHelp())
                    ->required(fn (): bool => ! self::isFoundationEditor())
                    ->searchable()
                    ->dehydrateStateUsing(fn (mixed $state): ?int => $state === null || $state === '' ? null : (int) $state)
                    ->rules([UnitScopeOptions::rule()])
                    ->native(false),
                Select::make('status')
                    ->label('Status')
                    ->options(self::statusOptions())
                    ->default(PublishStatus::Draft->value)
                    ->required()
                    ->visible(fn (): bool => self::canPublish())
                    ->native(false),
                TextInput::make('question')
                    ->label('Pertanyaan')
                    ->required()
                    ->maxLength(200)
                    ->columnSpanFull(),
                Textarea::make('answer')
                    ->label('Jawaban')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0)
                    ->helperText('Bisa juga diubah dengan menarik baris di daftar.'),
                TextInput::make('lock_version')
                    ->label('Versi kunci')
                    ->numeric()
                    ->disabled()
                    ->dehydrated(false)
                    ->visible(fn (mixed $record): bool => $record !== null),
            ])
            ->columns(2);
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            PublishStatus::Draft->value => PublishStatus::Draft->label(),
            PublishStatus::Published->value => PublishStatus::Published->label(),
        ];
    }

    public static function isFoundationEditor(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->all_units;
    }

    public static function canPublish(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can(Permission::ContentPublish->value);
    }

    public static function unitHelp(): string
    {
        return self::isFoundationEditor()
            ? 'Kosongkan untuk FAQ umum portal.'
            : 'Hanya unit dalam scope Anda.';
    }
}
