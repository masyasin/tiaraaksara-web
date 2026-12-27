<?php

declare(strict_types=1);

namespace App\Filament\Resources\PortalBlocks\Schemas;

use App\Domain\Content\Enums\PartnerGroup;
use App\Domain\Content\Enums\SectionKey;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\ContentBlock;
use App\Filament\Forms\Components\PhotoUpload;
use App\Filament\Support\LiveContentLock;
use App\Filament\Support\UnitScopeOptions;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

final class PortalBlockForm
{
    private const PHOTO_TYPES = ['hero', 'activity', ContentBlock::TYPE_SECTION, 'partner', 'video'];

    /**
     * Label tipe blok 04 §5.2.
     *
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'hero' => 'Hero',
            'ribbon' => 'Ribbon',
            'stat' => 'Statistik',
            'milestone' => 'Tonggak',
            'activity' => 'Aktivitas',
            'reason' => 'Alasan memilih',
            ContentBlock::TYPE_SECTION => 'Teks seksi',
            'partner' => 'Mitra',
            'curriculum' => 'Kurikulum',
            'video' => 'Video',
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function sectionOptions(): array
    {
        $options = [];

        foreach (SectionKey::cases() as $key) {
            $options[$key->value] = $key->label();
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    private static function partnerOptions(): array
    {
        $options = [];

        foreach (PartnerGroup::cases() as $group) {
            $options[$group->value] = $group->label();
        }

        return $options;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('block_type')
                    ->label('Tipe blok')
                    ->options(self::typeOptions())
                    ->required()
                    ->live()
                    ->native(false),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draf',
                        'published' => 'Terbit',
                    ])
                    ->required()
                    ->default('draft'),
                // `label_small` berarti lain di tiap tipe (04 §5.2), jadi
                // beberapa komponen berbagi state dengan kunci berbeda.
                Select::make('label_small')
                    ->key('section_key')
                    ->label('Bagian halaman')
                    ->options(self::sectionOptions())
                    ->required()
                    ->live()
                    ->native(false)
                    // Dua seksi ini membentuk identitas jenjang yang berdiri sendiri.
                    ->helperText(fn (Get $get): ?string => match ($get('label_small')) {
                        SectionKey::Identitas->value => 'Untuk jenjang dengan identitas sendiri: Judul = nama di header, Isi = sebutan di atas nama, Foto = logo, Tautan = Instagram.',
                        SectionKey::Footer->value => 'Untuk jenjang dengan identitas sendiri: Judul = pemegang hak cipta, Isi = alamat.',
                        SectionKey::LembagaTerkait->value => 'Panel pesantren di beranda: Judul, Isi, Tautan = alamat websitenya, dan Teks tombol. Logonya mengikuti identitas pesantren.',
                        default => null,
                    })
                    ->visible(fn (Get $get): bool => $get('block_type') === ContentBlock::TYPE_SECTION),
                // Dikosongkan untuk tipe lain juga saat tersembunyi, agar blok
                // yang diganti tipenya tidak tertinggal ber-unit.
                Select::make('unit_id')
                    ->label('Khusus jenjang')
                    ->options(fn (): array => UnitScopeOptions::labels())
                    ->rules([UnitScopeOptions::rule()])
                    ->helperText('Kosongkan untuk teks portal.')
                    ->native(false)
                    ->visible(fn (Get $get): bool => $get('block_type') === ContentBlock::TYPE_SECTION)
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn (mixed $state, Get $get): ?int => $get('block_type') === ContentBlock::TYPE_SECTION && filled($state)
                        ? (int) $state
                        : null),
                Select::make('label_small')
                    ->key('partner_group')
                    ->label('Kelompok mitra')
                    ->options(self::partnerOptions())
                    ->required()
                    ->native(false)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'partner'),
                TextInput::make('label_small')
                    ->key('video_id')
                    ->label('ID video YouTube')
                    ->required()
                    ->regex('/^[A-Za-z0-9_-]{11}$/')
                    ->helperText('11 karakter sesudah "v=" pada alamat video.')
                    ->validationMessages(['regex' => 'Isi 11 karakter ID video, bukan alamat lengkap.'])
                    ->visible(fn (Get $get): bool => $get('block_type') === 'video'),
                TextInput::make('title')
                    ->label(fn (Get $get): string => $get('block_type') === 'partner' ? 'Nama mitra' : 'Judul')
                    ->required()
                    ->maxLength(120)
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label('Isi')
                    ->rows(3)
                    ->maxLength(600)
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => $get('block_type') !== 'stat'),
                TextInput::make('link_url')
                    ->label('Tautan')
                    ->maxLength(255)
                    ->helperText('Diawali "/" (halaman situs ini) atau "https://".')
                    ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || ! ContentBlock::isAllowedLink($value)) {
                            $fail('Tautan harus diawali "/" atau "https://".');
                        }
                    })
                    ->visible(fn (Get $get): bool => in_array($get('block_type'), ['hero', 'partner'], true)
                        || ($get('block_type') === ContentBlock::TYPE_SECTION
                            && in_array($get('label_small'), [SectionKey::Identitas->value, SectionKey::LembagaTerkait->value], true))),
                TextInput::make('link_label')
                    ->label('Teks tombol')
                    ->maxLength(40)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'hero'
                        || ($get('block_type') === ContentBlock::TYPE_SECTION && $get('label_small') === SectionKey::LembagaTerkait->value)),
                TextInput::make('value_num')
                    ->label('Angka')
                    ->numeric()
                    ->minValue(0)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'stat'),
                TextInput::make('value_suffix')
                    ->label('Akhiran angka')
                    ->maxLength(10)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'stat'),
                TextInput::make('label_small')
                    ->key('stat_label')
                    ->label('Label kecil')
                    ->maxLength(40)
                    ->visible(fn (Get $get): bool => $get('block_type') === 'stat'),
                PhotoUpload::make('block_image')
                    ->label('Foto blok')
                    // Ukuran banner slider: lebar penuh tanpa terpotong.
                    ->hint(fn (Get $get): ?string => $get('block_type') === 'hero' ? 'Mendatar 1890 × 1063 piksel' : null)
                    ->collection(MediaCollection::BLOCK_IMAGE)
                    ->alt(fn (Get $get): ?string => $get('block_alt'))
                    ->decorative(fn (Get $get): bool => (bool) $get('block_decorative'))
                    ->columnSpanFull()
                    ->disabled(fn (?ContentBlock $record): bool => LiveContentLock::applies($record))
                    ->helperText(fn (?ContentBlock $record): ?string => LiveContentLock::applies($record)
                        ? LiveContentLock::PHOTO_HELP
                        : null)
                    ->visible(fn (Get $get): bool => in_array($get('block_type'), self::PHOTO_TYPES, true)),
                PhotoUpload::make('block_image_mobile')
                    ->label('Foto untuk ponsel (opsional)')
                    ->hint('Tegak 1063 × 1890 piksel')
                    ->collection(MediaCollection::BLOCK_IMAGE_MOBILE)
                    ->alt(fn (Get $get): ?string => $get('block_alt'))
                    ->columnSpanFull()
                    ->disabled(fn (?ContentBlock $record): bool => LiveContentLock::applies($record))
                    ->helperText(fn (?ContentBlock $record): string => LiveContentLock::applies($record)
                        ? LiveContentLock::PHOTO_HELP
                        : 'Bila kosong, ponsel menampilkan foto mendatar di atas. Memakai alt yang sama.')
                    ->visible(fn (Get $get): bool => $get('block_type') === 'hero'),
                TextInput::make('block_alt')
                    ->label('Alt foto')
                    ->maxLength(160)
                    ->dehydrated(false)
                    ->disabled(fn (?ContentBlock $record): bool => LiveContentLock::applies($record))
                    ->visible(fn (Get $get): bool => in_array($get('block_type'), self::PHOTO_TYPES, true)),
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
                    ->visible(fn (?ContentBlock $record): bool => $record !== null),
            ])
            ->columns(2);
    }
}
