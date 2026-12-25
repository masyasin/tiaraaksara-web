<?php

declare(strict_types=1);

namespace App\Filament\Resources\Announcements\Schemas;

use App\Domain\Content\Enums\AnnouncementType;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Models\Announcement;
use App\Domain\Content\Models\ContentBlock;
use App\Domain\Content\Services\Announcements;
use App\Filament\Support\ContentFields;
use Closure;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

final class AnnouncementForm
{
    public const CLASH_TITLE = 'Ada popup lain yang aktif pada waktu yang sama';

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Jenis')
                    ->options(AnnouncementType::options())
                    ->default(AnnouncementType::Popup->value)
                    ->required()
                    ->live()
                    ->native(false),
                ContentFields::unit()
                    ->live()
                    ->helperText(fn (): string => ContentFields::isFoundationEditor()
                        ? 'Kosongkan agar tampil di semua situs.'
                        : 'Hanya unit dalam scope Anda.'),
                TextInput::make('title')
                    ->label(fn (Get $get): string => self::isPopup($get) ? 'Judul popup' : 'Isi teks berjalan')
                    ->maxLength(fn (Get $get): int => self::isPopup($get) ? 80 : 140)
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('body')
                    ->label('Isi singkat')
                    ->rows(2)
                    ->maxLength(300)
                    ->visible(fn (Get $get): bool => self::isPopup($get))
                    ->columnSpanFull(),
                Group::make(ContentFields::photo('photo', MediaCollection::POPUP_IMAGE, 'Gambar popup'))
                    ->visible(fn (Get $get): bool => self::isPopup($get))
                    ->columnSpanFull(),
                TextInput::make('link_label')
                    ->label('Teks tombol')
                    ->maxLength(30)
                    ->requiredWith('link_url')
                    ->visible(fn (Get $get): bool => self::isPopup($get)),
                TextInput::make('link_url')
                    ->label(fn (Get $get): string => self::isPopup($get) ? 'Tautan tombol' : 'Tautan (opsional)')
                    ->maxLength(255)
                    ->rule(self::linkRule())
                    ->helperText('Diawali "/" (halaman situs) atau "https://".'),
                DatePicker::make('starts_on')
                    ->label('Tampil mulai')
                    ->live()
                    ->helperText('Kosongkan agar langsung tampil.'),
                DatePicker::make('ends_on')
                    ->label('Sampai')
                    ->live()
                    ->afterOrEqual('starts_on')
                    ->helperText('Kosongkan bila tanpa batas akhir.')
                    ->validationMessages([
                        'after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
                    ]),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->live()
                    ->helperText('Matikan untuk menyembunyikan tanpa menghapus.')
                    ->columnSpanFull(),
                // Di bawah jadwal dan saklar: di situlah bentrok bisa diubah.
                Callout::make(self::CLASH_TITLE)
                    ->warning()
                    ->description(fn (Get $get, ?Announcement $record): ?HtmlString => self::draftClash($get, $record))
                    ->visible(fn (Get $get, ?Announcement $record): bool => self::draftClash($get, $record) !== null)
                    ->columnSpanFull(),
                ContentFields::status(),
                ContentFields::sortOrder(),
                ContentFields::lockVersion(),
            ])
            ->columns(2);
    }

    private static function isPopup(Get $get): bool
    {
        $type = $get('type');

        return ($type instanceof AnnouncementType ? $type : AnnouncementType::tryFrom((string) $type)) === AnnouncementType::Popup;
    }

    /**
     * Isi peringatan bentrok untuk `$popup`; `null` bila tidak ada popup lain di
     * situs dan waktu yang sama. Dipakai kotak di form dan notifikasi simpan.
     */
    public static function clashMessage(Announcement $popup): ?HtmlString
    {
        $service = app(Announcements::class);
        $others = $service->overlapping($popup);

        if ($others->isEmpty()) {
            return null;
        }

        $lines = ['Pengunjung hanya melihat satu popup: yang tanggal mulainya paling baru.'];

        foreach ($others as $other) {
            $winner = $service->beats($popup, $other) ? 'popup ini' : 'popup «'.$other->title.'»';
            $site = $other->unit === null ? 'semua situs' : $other->unit->short_name;
            $lines[] = e('Dengan «'.$other->title.'» ('.$site.'). Yang muncul: '.$winner.'.');
        }

        return new HtmlString(implode('<br>', $lines));
    }

    private static function draftClash(Get $get, ?Announcement $record): ?HtmlString
    {
        $popup = self::draft($get, $record);

        return $popup === null ? null : self::clashMessage($popup);
    }

    /**
     * Popup seperti yang akan tersimpan; `null` bila isian ini tidak mungkin
     * bentrok (bukan popup, dimatikan, atau unit belum dipilih).
     */
    private static function draft(Get $get, ?Announcement $record): ?Announcement
    {
        $unitId = filled($get('unit_id')) ? (int) $get('unit_id') : null;

        if (! self::isPopup($get) || ! $get('is_active') || ($unitId === null && ! ContentFields::isFoundationEditor())) {
            return null;
        }

        $date = static fn (mixed $value): ?string => filled($value) ? substr((string) $value, 0, 10) : null;
        $popup = $record === null ? new Announcement : clone $record;

        return $popup->forceFill([
            'unit_id' => $unitId,
            'starts_on' => $date($get('starts_on')),
            'ends_on' => $date($get('ends_on')),
        ]);
    }

    /** Tautan yang boleh ditaruh di situs publik: "/..." atau "https://...". */
    private static function linkRule(): Closure
    {
        return static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! ContentBlock::isAllowedLink($value)) {
                $fail('Tautan harus diawali "/" atau "https://".');
            }
        };
    }
}
