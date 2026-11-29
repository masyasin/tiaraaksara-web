<?php

declare(strict_types=1);

use App\Domain\Content\Exceptions\MediaException;
use App\Domain\Content\Media\MediaCollection;
use App\Domain\Content\Media\MediaValidator;
use App\Filament\Forms\Components\PhotoUpload;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('public');
});

/**
 * JPEG 1200×800 dari GD, tanpa metadata apa pun.
 */
function mediaTestJpeg(): string
{
    $image = imagecreatetruecolor(1200, 800);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 29, 95, 168));

    ob_start();
    imagejpeg($image, null, 90);
    $bytes = (string) ob_get_clean();

    imagedestroy($image);

    return $bytes;
}

/**
 * PNG 40×40; alfa penuh di seluruh kanvas bila `$withAlpha`.
 */
function mediaTestPng(bool $withAlpha): string
{
    $image = imagecreatetruecolor(40, 40);

    if ($withAlpha) {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, (int) imagecolorallocatealpha($image, 0, 0, 0, 127));
    } else {
        imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 10, 10));
    }

    ob_start();
    imagepng($image);
    $bytes = (string) ob_get_clean();

    imagedestroy($image);

    return $bytes;
}

function mediaTestJpegWithGps(): string
{
    $jpeg = mediaTestJpeg();
    $exif = "Exif\0\0GPSLatitude=-6.9147;GPSLongitude=107.6098";
    $segment = "\xFF\xE1".pack('n', strlen($exif) + 2).$exif;

    return substr($jpeg, 0, 2).$segment.substr($jpeg, 2);
}

it('menyimpan JPEG ber-GPS sebagai WebP tanpa EXIF dan LQIP', function (): void {
    $file = UploadedFile::fake()->createWithContent('gedung.jpg', mediaTestJpegWithGps());
    $validator = app(MediaValidator::class);
    $info = $validator->inspect($file, MediaCollection::UNIT_HERO2);

    $unit = Unit::factory()->create(['slug' => 'sdit']);
    $media = $unit->storeValidatedPhoto($file, MediaCollection::UNIT_HERO2, $info, 'Gedung SDIT');

    $stored = Storage::disk('public')->get($media->getPathRelativeToRoot());

    expect($stored)->not->toContain('GPSLatitude')
        ->and($media->file_name)->toMatch('/^[0-9a-f]{32}\.jpg$/')
        ->and($media->getCustomProperty('alt'))->toBe('Gedung SDIT')
        ->and($media->getCustomProperty('has_alpha'))->toBeFalse()
        ->and($media->getCustomProperty('lqip'))->toStartWith('data:image/webp;base64,')
        ->and($media->hasGeneratedConversion('w480'))->toBeTrue();

    $conversion = (string) file_get_contents($media->getPath('w480'));

    expect(substr($conversion, 0, 4))->toBe('RIFF')
        ->and(substr($conversion, 8, 4))->toBe('WEBP');
});

it('menolak berkas PHP yang menyamar sebagai JPEG', function (): void {
    $file = UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo "pwn";');

    expect(fn () => app(MediaValidator::class)->inspect($file, MediaCollection::UNIT_HERO2))
        ->toThrow(MediaException::class, 'Hanya foto JPEG, PNG, atau WebP');
});

it('menolak nama berkas dengan ekstensi berbahaya di tengah', function (): void {
    $file = UploadedFile::fake()->createWithContent('foto.php.jpg', mediaTestJpeg());

    expect(fn () => app(MediaValidator::class)->inspect($file, MediaCollection::UNIT_HERO2))
        ->toThrow(MediaException::class, 'ekstensi yang tidak diizinkan');
});

it('menolak SVG dan berkas kosong', function (): void {
    $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

    expect(fn () => app(MediaValidator::class)->inspect($svg, MediaCollection::UNIT_HERO2))
        ->toThrow(MediaException::class);

    $empty = UploadedFile::fake()->createWithContent('kosong.jpg', '');

    expect(fn () => app(MediaValidator::class)->inspect($empty, MediaCollection::UNIT_HERO2))
        ->toThrow(MediaException::class);
});

it('menerima PNG transparan untuk koleksi model', function (): void {
    $file = UploadedFile::fake()->createWithContent('model.png', mediaTestPng(true));
    $info = app(MediaValidator::class)->inspect($file, MediaCollection::UNIT_MODEL);

    expect($info->hasAlpha)->toBeTrue()
        ->and($info->mime)->toBe('image/png');
});

it('menolak JPEG dan PNG opaque untuk koleksi model', function (): void {
    $jpeg = UploadedFile::fake()->createWithContent('model.jpg', mediaTestJpeg());

    expect(fn () => app(MediaValidator::class)->inspect($jpeg, MediaCollection::UNIT_MODEL))
        ->toThrow(MediaException::class, 'latar transparan');

    $opaque = UploadedFile::fake()->createWithContent('model.png', mediaTestPng(false));

    expect(fn () => app(MediaValidator::class)->inspect($opaque, MediaCollection::UNIT_MODEL))
        ->toThrow(MediaException::class, 'latar transparan');
});

it('membuat komponen unggah dengan koleksi pending sebagai default', function (): void {
    $component = PhotoUpload::make('foto');

    expect($component->getCollection())->toBe(MediaCollection::PENDING);

    $component->collection(MediaCollection::FACILITY_PHOTO);

    expect($component->getCollection())->toBe(MediaCollection::FACILITY_PHOTO);
});

it('mewajibkan alt kecuali gambar ditandai dekoratif', function (): void {
    expect(fn () => PhotoUpload::assertAlt('data.photo', '   ', false))
        ->toThrow(ValidationException::class);

    PhotoUpload::assertAlt('data.photo', null, true);
    PhotoUpload::assertAlt('data.photo', 'Gedung sekolah', false);

    expect(true)->toBeTrue();
});

it('mengunci ekstensi dan melarang eksekusi skrip di media publik', function (): void {
    expect(config('media-library.allowed_extensions'))->toBe(['jpg', 'jpeg', 'png', 'webp'])
        ->and(config('media-library.max_file_size'))->toBe(MediaValidator::MAX_BYTES);

    $htaccess = (string) file_get_contents(base_path('storage/app/public/.htaccess'));

    expect($htaccess)->toContain('php_flag engine off')
        ->toContain('Require all denied')
        ->toContain('X-Content-Type-Options');
});
