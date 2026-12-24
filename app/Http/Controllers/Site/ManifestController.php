<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Content\Services\WebAppIdentity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** `GET /manifest.webmanifest` per host (05 §2, ADR-008). */
final class ManifestController
{
    public function __invoke(Request $request, WebAppIdentity $identity): JsonResponse
    {
        $unit = $request->route('unit');

        return new JsonResponse(
            $identity->manifest(is_string($unit) ? $unit : null),
            200,
            ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'private, max-age=3600'],
        );
    }
}
