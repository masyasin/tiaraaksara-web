<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Access\Enums\NavigationGroup;
use App\Domain\Access\Enums\Permission;
use App\Domain\Audit\Services\Audit;
use App\Domain\Content\Models\SiteSetting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Pengaturan situs global (05 §2 `Page SiteSettings`, FR-024, FR-009, 08 §6).
 *
 * Seluruh kunci di halaman ini bersifat global (`unit_id` NULL) — hanya
 * pemegang `all_units` yang boleh melihat/mengubahnya (06 §1.4), sejalan
 * dengan konten yayasan lain.
 *
 * @property-read Schema $form
 */
final class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Pengaturan Situs';

    protected static ?string $title = 'Pengaturan Situs';

    protected static string|\UnitEnum|null $navigationGroup = NavigationGroup::Pengaturan;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.site-settings';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->can(Permission::SettingView->value)
            && $user->all_units;
    }

    private static function canEdit(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->can(Permission::SettingUpdate->value)
            && $user->all_units;
    }

    public function mount(): void
    {
        $this->form->fill([
            // Default sama dengan `PageDataService`, agar simpan pertama tidak
            // menimpa nama yayasan dengan string kosong.
            'contact_yayasan' => SiteSetting::get(SiteSetting::CONTACT_YAYASAN, (string) config('app.name', 'Tiara Aksara')),
            'contact_hours' => SiteSetting::get(SiteSetting::CONTACT_HOURS, ''),
            'contact_brochure' => SiteSetting::get(SiteSetting::CONTACT_BROCHURE, ''),
            'contact_app_url' => SiteSetting::get(SiteSetting::CONTACT_APP_URL, ''),
            'contact_app_ios_url' => SiteSetting::get(SiteSetting::CONTACT_APP_IOS_URL, ''),
            'contact_phone' => SiteSetting::get(SiteSetting::CONTACT_PHONE, ''),
            'contact_whatsapp' => SiteSetting::get(SiteSetting::CONTACT_WHATSAPP, ''),
            'contact_email' => SiteSetting::get(SiteSetting::CONTACT_EMAIL, ''),
            'contact_address' => SiteSetting::get(SiteSetting::CONTACT_ADDRESS, ''),
            'contact_maps_url' => SiteSetting::get(SiteSetting::CONTACT_MAPS_URL, ''),
            'social_instagram' => SiteSetting::get(SiteSetting::CONTACT_SOCIALS, [])['instagram'] ?? '',
            'social_facebook' => SiteSetting::get(SiteSetting::CONTACT_SOCIALS, [])['facebook'] ?? '',
            'social_youtube' => SiteSetting::get(SiteSetting::CONTACT_SOCIALS, [])['youtube'] ?? '',
            'social_tiktok' => SiteSetting::get(SiteSetting::CONTACT_SOCIALS, [])['tiktok'] ?? '',
            'seo_default_title' => SiteSetting::get(SiteSetting::SEO_DEFAULT_TITLE, ''),
            'seo_default_description' => SiteSetting::get(SiteSetting::SEO_DEFAULT_DESCRIPTION, ''),
            'ambulance_enabled' => (bool) SiteSetting::get(SiteSetting::AMBULANCE_ENABLED, false),
            'ambulance_phone' => SiteSetting::get(SiteSetting::AMBULANCE_PHONE, ''),
            'ambulance_text' => SiteSetting::get(SiteSetting::AMBULANCE_TEXT, ''),
            'privacy_body' => SiteSetting::get(SiteSetting::PRIVACY_BODY, ''),
            'four_eyes' => SiteSetting::fourEyesEnabled(),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $disabled = ! self::canEdit();

        return $schema
            ->components([
                Section::make('Kontak')
                    ->schema([
                        TextInput::make('contact_yayasan')->label('Nama yayasan')->required()->maxLength(120)->columnSpanFull(),
                        TextInput::make('contact_phone')->label('Telepon')->maxLength(30),
                        TextInput::make('contact_whatsapp')->label('WhatsApp')->maxLength(30),
                        TextInput::make('contact_email')->label('Email')->email()->maxLength(120),
                        Textarea::make('contact_address')->label('Alamat')->rows(2)->columnSpanFull(),
                        TextInput::make('contact_maps_url')->label('URL Google Maps')->url()->columnSpanFull(),
                        TextInput::make('contact_hours')->label('Jam layanan')->maxLength(80)->columnSpanFull(),
                        TextInput::make('contact_brochure')
                            ->label('Tautan brosur')
                            ->url()
                            ->rule('url:https')
                            ->maxLength(255)
                            ->helperText('Wajib diawali https://')
                            ->columnSpanFull(),
                        TextInput::make('contact_app_url')
                            ->label('Aplikasi Android (tautan Google Play)')
                            ->url()
                            ->rule('url:https')
                            ->maxLength(255)
                            ->helperText('Wajib diawali https://. Kosongkan untuk menyembunyikan tombolnya.')
                            ->columnSpanFull(),
                        TextInput::make('contact_app_ios_url')
                            ->label('Aplikasi iOS (tautan App Store)')
                            ->url()
                            ->rule('url:https')
                            ->maxLength(255)
                            ->helperText('Wajib diawali https://. Kosongkan untuk menyembunyikan tombolnya.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Media sosial')
                    ->schema([
                        TextInput::make('social_instagram')->label('Instagram')->url(),
                        TextInput::make('social_facebook')->label('Facebook')->url(),
                        TextInput::make('social_youtube')->label('YouTube')->url(),
                        TextInput::make('social_tiktok')->label('TikTok')->url(),
                    ])
                    ->columns(2),
                Section::make('SEO default')
                    ->schema([
                        TextInput::make('seo_default_title')->label('Judul default')->maxLength(70),
                        Textarea::make('seo_default_description')->label('Deskripsi default')->rows(2)->maxLength(170),
                    ]),
                Section::make('Ambulans')
                    ->schema([
                        Toggle::make('ambulance_enabled')->label('Tampilkan tombol ambulans'),
                        TextInput::make('ambulance_phone')->label('Telepon ambulans')->maxLength(30),
                        TextInput::make('ambulance_text')->label('Teks tombol')->maxLength(60),
                    ])
                    ->columns(3),
                Section::make('Privasi')
                    ->schema([
                        Textarea::make('privacy_body')->label('Isi kebijakan privasi (Markdown sederhana)')->rows(6)->columnSpanFull(),
                    ]),
                Section::make('Persetujuan konten')
                    ->schema([
                        Toggle::make('four_eyes')
                            ->label('Wajibkan peninjau berbeda dari pengaju (four-eyes)')
                            ->helperText('BR-003: bila aktif, peninjau tidak boleh menyetujui revisinya sendiri.'),
                    ]),
            ])
            ->disabled($disabled)
            ->statePath('data');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Simpan')
                ->visible(fn (): bool => self::canEdit())
                ->action('save'),
        ];
    }

    public function save(): void
    {
        abort_unless(self::canEdit(), 403);

        /** @var array<string, mixed> $data */
        $data = $this->form->getState();
        $userId = Auth::id() === null ? null : (int) Auth::id();

        // Filament mendehidrasi TextInput/Textarea kosong menjadi `null`,
        // sementara `site_settings.value` NOT NULL — teks kosong disimpan
        // sebagai string kosong, bukan null.
        $str = static fn (mixed $value): string => $value ?? '';

        $values = [
            SiteSetting::CONTACT_YAYASAN => $str($data['contact_yayasan']),
            SiteSetting::CONTACT_PHONE => $str($data['contact_phone']),
            SiteSetting::CONTACT_WHATSAPP => $str($data['contact_whatsapp']),
            SiteSetting::CONTACT_EMAIL => $str($data['contact_email']),
            SiteSetting::CONTACT_ADDRESS => $str($data['contact_address']),
            SiteSetting::CONTACT_MAPS_URL => $str($data['contact_maps_url']),
            SiteSetting::CONTACT_HOURS => $str($data['contact_hours']),
            SiteSetting::CONTACT_BROCHURE => $str($data['contact_brochure']),
            SiteSetting::CONTACT_APP_URL => $str($data['contact_app_url']),
            SiteSetting::CONTACT_APP_IOS_URL => $str($data['contact_app_ios_url']),
            SiteSetting::CONTACT_SOCIALS => [
                'instagram' => $str($data['social_instagram']),
                'facebook' => $str($data['social_facebook']),
                'youtube' => $str($data['social_youtube']),
                'tiktok' => $str($data['social_tiktok']),
            ],
            SiteSetting::SEO_DEFAULT_TITLE => $str($data['seo_default_title']),
            SiteSetting::SEO_DEFAULT_DESCRIPTION => $str($data['seo_default_description']),
            SiteSetting::AMBULANCE_ENABLED => (bool) $data['ambulance_enabled'],
            SiteSetting::AMBULANCE_PHONE => $str($data['ambulance_phone']),
            SiteSetting::AMBULANCE_TEXT => $str($data['ambulance_text']),
            SiteSetting::PRIVACY_BODY => $str($data['privacy_body']),
            SiteSetting::FOUR_EYES => (bool) $data['four_eyes'],
        ];

        if ($values[SiteSetting::PRIVACY_BODY] !== SiteSetting::get(SiteSetting::PRIVACY_BODY, '')) {
            $values[SiteSetting::PRIVACY_UPDATED_AT] = now()->toDateString();
        }

        $changes = SiteSetting::setMany($values, $userId);

        if ($changes['after'] !== []) {
            app(Audit::class)->record(
                'setting.updated',
                actorId: $userId,
                entityType: 'site_setting',
                before: $changes['before'],
                after: $changes['after'],
            );
        }

        Notification::make()->title('Pengaturan disimpan.')->success()->send();
    }
}
