<?php

declare(strict_types=1);

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Domain\Access\Enums\Permission;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Testimonial;
use App\Filament\Forms\Components\PhotoUpload;
use App\Filament\Support\LiveContentLock;
use App\Filament\Support\UnitScopeOptions;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * Form testimoni (05 §3.2): nama, peran, ringkasan, foto, unit (multi),
 * izin publikasi tersimpan (BR-004).
 */
final class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('person_name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(100)
                    ->helperText('Orang tua/alumni dewasa; jangan nama anak (BR-004).'),
                TextInput::make('person_role')
                    ->label('Peran')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('Wali murid SDIT'),
                Select::make('units')
                    ->label('Unit')
                    ->relationship(
                        'units',
                        'short_name',
                        modifyQueryUsing: fn (Builder $query): Builder => $query->orderBy('units.sort_order'),
                    )
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->required(fn (): bool => ! self::isFoundationEditor())
                    ->helperText(self::unitHelp())
                    ->rules([UnitScopeOptions::rule()]),
                Select::make('status')
                    ->label('Status')
                    ->options(self::statusOptions())
                    ->default(PublishStatus::Draft->value)
                    ->required()
                    ->visible(fn (): bool => self::canPublish())
                    ->native(false),
                Textarea::make('summary')
                    ->label('Ringkasan testimoni')
                    ->required()
                    ->rows(3)
                    ->maxLength(300)
                    ->columnSpanFull(),
                Toggle::make('consent_on_file')
                    ->label('Izin publikasi tertulis tersimpan')
                    ->helperText('BR-004: testimoni tidak dapat diterbitkan tanpa izin tertulis.')
                    ->required(fn (Get $get): bool => $get('status') === PublishStatus::Published->value)
                    ->validationMessages([
                        'required' => 'Izin publikasi tertulis wajib ada sebelum testimoni diterbitkan (BR-004).',
                    ])
                    ->inline(false),
                TextInput::make('sort_order')
                    ->label('Urutan')
                    ->numeric()
                    ->default(0),
                PhotoUpload::make('photo')
                    ->label('Foto')
                    ->collection(MediaCollection::TESTIMONIAL_PHOTO)
                    ->alt(fn (Get $get): ?string => $get('photo_alt'))
                    ->decorative(false)
                    ->disabled(fn (?Testimonial $record): bool => LiveContentLock::applies($record))
                    ->helperText(fn (?Testimonial $record): ?string => LiveContentLock::applies($record) ? LiveContentLock::PHOTO_HELP : null)
                    ->columnSpanFull(),
                TextInput::make('photo_alt')
                    ->label('Alt foto')
                    ->maxLength(160)
                    ->dehydrated(false)
                    ->disabled(fn (?Testimonial $record): bool => LiveContentLock::applies($record))
                    ->columnSpanFull(),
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
            ? 'Kosongkan bila testimoni berlaku untuk semua unit (konten yayasan).'
            : 'Hanya unit dalam scope Anda.';
    }
}
