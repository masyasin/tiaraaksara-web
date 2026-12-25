<?php

declare(strict_types=1);

namespace App\Filament\Resources\Units\Schemas;

use App\Domain\Content\Enums\ExtracurricularType;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Services\SpmbLinkBuilder;
use App\Filament\Forms\Components\PhotoUpload;
use App\Filament\Forms\Components\ThemeColorPicker;
use App\Filament\Support\LiveContentLock;
use App\Models\Unit;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Form halaman unit 05 §3.2: Identitas · Tema · Fakta/Pilar/Keseharian ·
 * Program · Foto · SPMB & kontak · SEO.
 */
final class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Halaman unit')
                    ->columnSpanFull()
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('Identitas')
                            ->schema([
                                TextInput::make('slug')
                                    ->label('Subdomain')
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->helperText('Subdomain tidak diubah dari panel.'),
                                TextInput::make('short_name')
                                    ->label('Nama pendek')
                                    ->required()
                                    ->maxLength(30),
                                TextInput::make('name')
                                    ->label('Nama unit')
                                    ->required()
                                    ->maxLength(120),
                                TextInput::make('full_name')
                                    ->label('Nama lengkap')
                                    ->required()
                                    ->maxLength(160),
                                TextInput::make('arabic_name')
                                    ->label('Nama Arab')
                                    ->maxLength(160),
                                Select::make('level')
                                    ->label('Jenjang')
                                    ->options([
                                        'tk' => 'TK',
                                        'sd' => 'SD',
                                        'smp' => 'SMP',
                                        'smk' => 'SMK',
                                        'pesantren' => 'Pesantren',
                                    ])
                                    ->required(),
                                TextInput::make('age_label')
                                    ->label('Label usia')
                                    ->required()
                                    ->maxLength(60),
                                TextInput::make('tagline')
                                    ->label('Tagline')
                                    ->required()
                                    ->maxLength(160)
                                    ->columnSpanFull(),
                                Textarea::make('intro')
                                    ->label('Pengantar')
                                    ->required()
                                    ->rows(4)
                                    ->columnSpanFull(),
                                TextInput::make('program_title')
                                    ->label('Judul bagian program')
                                    ->required()
                                    ->maxLength(80),
                                TextInput::make('day_title')
                                    ->label('Judul keseharian')
                                    ->required()
                                    ->maxLength(80),
                                Toggle::make('is_active')
                                    ->label('Unit aktif')
                                    ->inline(false),
                            ])
                            ->columns(2),

                        Tab::make('Tema')
                            ->schema([
                                ThemeColorPicker::make('theme.brand')
                                    ->label('Warna brand')
                                    ->required(),
                                ThemeColorPicker::make('theme.deep')
                                    ->label('Warna dalam')
                                    ->required(),
                                ThemeColorPicker::make('theme.accent')
                                    ->label('Warna aksen')
                                    ->required(),
                                ThemeColorPicker::make('theme.soft')
                                    ->label('Warna lembut')
                                    ->required(),
                                Toggle::make('theme.night')
                                    ->label('Hero malam (pesantren)')
                                    ->inline(false),
                            ])
                            ->columns(2),

                        Tab::make('Fakta, pilar & keseharian')
                            ->schema([
                                Repeater::make('facts')
                                    ->label('Fakta singkat')
                                    ->schema([
                                        TextInput::make('label')->label('Label')->required()->maxLength(40),
                                        TextInput::make('value')->label('Nilai')->required()->maxLength(80),
                                    ])
                                    ->columns(2)
                                    ->reorderable()
                                    ->addActionLabel('Tambah fakta')
                                    ->default([]),
                                Repeater::make('pillars')
                                    ->label('Pilar pendidikan')
                                    ->schema([
                                        TextInput::make('title')->label('Judul')->required()->maxLength(80),
                                        Textarea::make('description')->label('Penjelasan')->required()->rows(2)->maxLength(300),
                                    ])
                                    ->reorderable()
                                    ->addActionLabel('Tambah pilar')
                                    ->default([]),
                                Repeater::make('schedule')
                                    ->label('Sehari di unit')
                                    ->schema([
                                        TextInput::make('time')->label('Waktu')->required()->maxLength(10),
                                        TextInput::make('label')->label('Kegiatan')->required()->maxLength(120),
                                    ])
                                    ->columns(2)
                                    ->reorderable()
                                    ->addActionLabel('Tambah baris jadwal')
                                    ->default([]),
                            ]),

                        Tab::make('Profil jenjang')
                            ->schema([
                                Textarea::make('head_greeting')
                                    ->label('Sambutan kepala')
                                    ->helperText('Nama dan foto kepala diambil dari Guru & staf yang ditandai pimpinan.')
                                    ->rows(6)
                                    ->maxLength(3000),
                                Textarea::make('vision')
                                    ->label('Visi')
                                    ->rows(3)
                                    ->maxLength(600),
                                Repeater::make('missions')
                                    ->label('Misi')
                                    ->simple(Textarea::make('value')->required()->rows(2)->maxLength(300))
                                    ->reorderable()
                                    ->addActionLabel('Tambah misi')
                                    ->default([]),
                                Repeater::make('graduate_profile')
                                    ->label('Profil lulusan')
                                    ->simple(TextInput::make('value')->required()->maxLength(200))
                                    ->reorderable()
                                    ->addActionLabel('Tambah butir')
                                    ->default([]),
                                Repeater::make('subjects')
                                    ->label('Mata pelajaran')
                                    ->simple(TextInput::make('value')->required()->maxLength(80))
                                    ->reorderable()
                                    ->addActionLabel('Tambah mata pelajaran')
                                    ->default([]),
                                Repeater::make('extracurriculars')
                                    ->label('Ekstrakurikuler')
                                    ->schema([
                                        TextInput::make('name')->label('Nama')->required()->maxLength(80),
                                        Select::make('type')
                                            ->label('Jenis')
                                            ->options(self::extracurricularOptions())
                                            ->required()
                                            ->native(false),
                                    ])
                                    ->columns(2)
                                    ->reorderable()
                                    ->addActionLabel('Tambah ekstrakurikuler')
                                    ->default([]),
                            ]),

                        Tab::make('Program')
                            ->schema([
                                Repeater::make('programs')
                                    ->relationship()
                                    ->label('Program unggulan')
                                    ->schema([
                                        TextInput::make('title')->label('Judul')->required()->maxLength(100),
                                        TextInput::make('tag')->label('Tag')->maxLength(30),
                                        Textarea::make('description')->label('Penjelasan')->required()->rows(2)->maxLength(400),
                                        PhotoUpload::make('program_photo')
                                            ->label('Foto program')
                                            ->collection(MediaCollection::PROGRAM_PHOTO)
                                            ->alt(fn (Get $get): ?string => $get('program_alt'))
                                            ->decorative(false),
                                        TextInput::make('program_alt')
                                            ->label('Alt foto')
                                            ->maxLength(160)
                                            ->dehydrated(false),
                                    ])
                                    ->columns(2)
                                    ->orderColumn('sort_order')
                                    ->reorderableWithButtons()
                                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                                    ->addActionLabel('Tambah program')
                                    ->default([])
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record))
                                    ->helperText(fn (?Unit $record): ?string => LiveContentLock::applies($record)
                                        ? 'Program unggulan hanya bisa diubah oleh penerbit.'
                                        : null),
                            ]),

                        Tab::make('Foto')
                            ->schema([
                                PhotoUpload::make('model_photo')
                                    ->label('Foto model (cutout, wajib transparan)')
                                    ->collection(MediaCollection::UNIT_MODEL)
                                    ->alt(fn (Get $get): ?string => $get('model_alt'))
                                    ->decorative(fn (Get $get): bool => (bool) $get('model_decorative'))
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record))
                                    ->helperText(fn (?Unit $record): ?string => LiveContentLock::applies($record) ? LiveContentLock::PHOTO_HELP : null),
                                TextInput::make('model_alt')
                                    ->label('Alt foto model')
                                    ->maxLength(160)
                                    ->dehydrated(false)
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record)),
                                Toggle::make('model_decorative')
                                    ->label('Dekoratif (tanpa alt)')
                                    ->dehydrated(false)
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record)),
                                PhotoUpload::make('hero2_photo')
                                    ->label('Foto hero 2')
                                    ->collection(MediaCollection::UNIT_HERO2)
                                    ->alt(fn (Get $get): ?string => $get('hero2_alt'))
                                    ->decorative(fn (Get $get): bool => (bool) $get('hero2_decorative'))
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record))
                                    ->helperText(fn (?Unit $record): ?string => LiveContentLock::applies($record) ? LiveContentLock::PHOTO_HELP : null),
                                TextInput::make('hero2_alt')
                                    ->label('Alt foto hero 2')
                                    ->maxLength(160)
                                    ->dehydrated(false)
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record)),
                                Toggle::make('hero2_decorative')
                                    ->label('Dekoratif (tanpa alt)')
                                    ->dehydrated(false)
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record)),
                                PhotoUpload::make('hero3_photo')
                                    ->label('Foto hero 3')
                                    ->collection(MediaCollection::UNIT_HERO3)
                                    ->alt(fn (Get $get): ?string => $get('hero3_alt'))
                                    ->decorative(fn (Get $get): bool => (bool) $get('hero3_decorative'))
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record))
                                    ->helperText(fn (?Unit $record): ?string => LiveContentLock::applies($record) ? LiveContentLock::PHOTO_HELP : null),
                                TextInput::make('hero3_alt')
                                    ->label('Alt foto hero 3')
                                    ->maxLength(160)
                                    ->dehydrated(false)
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record)),
                                Toggle::make('hero3_decorative')
                                    ->label('Dekoratif (tanpa alt)')
                                    ->dehydrated(false)
                                    ->disabled(fn (?Unit $record): bool => LiveContentLock::applies($record)),
                            ])
                            ->columns(2),

                        Tab::make('SPMB & kontak')
                            ->schema([
                                Select::make('spmb_status')
                                    ->label('Status SPMB')
                                    ->options([
                                        'open' => 'Dibuka',
                                        'soon' => 'Segera',
                                        'closed' => 'Ditutup',
                                    ])
                                    ->required(),
                                TextInput::make('spmb_period_label')
                                    ->label('Label periode')
                                    ->maxLength(80),
                                TextInput::make('spmb_url')
                                    ->label('URL SPMB unit')
                                    ->url()
                                    ->maxLength(255)
                                    ->rules([self::spmbUrlAllowlistRule()])
                                    ->helperText('Kosongkan untuk memakai URL SPMB global. Host tujuan wajib ada di allowlist SPMB (BR-001, SEC-012).'),
                                TextInput::make('whatsapp_e164')
                                    ->label('WhatsApp (format 62…)')
                                    ->tel()
                                    ->maxLength(16)
                                    ->rule('regex:/^62[0-9]{8,14}$/'),
                            ])
                            ->columns(2),

                        Tab::make('SEO')
                            ->schema([
                                TextInput::make('seo_title')
                                    ->label('Judul SEO')
                                    ->maxLength(70),
                                TextInput::make('seo_description')
                                    ->label('Deskripsi SEO')
                                    ->maxLength(170)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),
                    ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function extracurricularOptions(): array
    {
        $options = [];

        foreach (ExtracurricularType::cases() as $type) {
            $options[$type->value] = $type->label();
        }

        return $options;
    }

    /**
     * BR-001/SEC-012: kosong diperbolehkan (memakai `spmb.base_url` global);
     * terisi wajib `https` dan host-nya ada di allowlist SPMB.
     */
    private static function spmbUrlAllowlistRule(): ValidationRule
    {
        return new class implements ValidationRule
        {
            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
                if (! is_string($value) || $value === '') {
                    return;
                }

                if (! app(SpmbLinkBuilder::class)->isAllowedUrl($value)) {
                    $fail('Host URL SPMB harus ada di allowlist SPMB (SEC-012).');
                }
            }
        };
    }
}
