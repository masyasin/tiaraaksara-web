<?php

declare(strict_types=1);

namespace Database\Seeders\Concerns;

use App\Domain\Content\Media\MediaValidator;
use Database\Seeders\PrototypeData;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Spatie\MediaLibrary\HasMedia;

trait AttachesSeedPhotos
{
    /**
     * Jalur yang sama dengan unggahan panel. Berkas dicari di `PortalPhotos`
     * lalu di foto prototipe; berkas yang hilang menghentikan seed.
     */
    private function attach(Model&HasMedia $model, string $key, string $collection, string $alt): void
    {
        $found = glob(__DIR__.'/../PortalPhotos/'.$key.'.*') ?: [];
        $path = $found[0] ?? PrototypeData::photoPath($key);
        $store = [$model, 'storeValidatedPhoto'];

        if ($path === null || ! is_callable($store)) {
            throw new RuntimeException("Foto seeder '{$key}' tidak ditemukan.");
        }

        $file = new UploadedFile($path, basename($path), null, null, true);

        $store($file, $collection, app(MediaValidator::class)->inspect($file, $collection), $alt);
    }
}
