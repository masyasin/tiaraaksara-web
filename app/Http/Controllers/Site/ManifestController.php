<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\WebAppIdentity;
use Illuminate\Http\JsonResponse;

/** `GET /manifest.webmanifest` (05 §2, ADR-008): satu aplikasi untuk seluruh situs. */
final class ManifestController
{
    public function __invoke(WebAppIdentity $identity): JsonResponse
    {
        return new JsonResponse(
            $identity->manifest(),
            200,
            ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'private, max-age=3600'],
        );
    }
}
