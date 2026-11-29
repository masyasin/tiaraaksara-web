<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menerima laporan pelanggaran CSP (report-uri) dan menyimpannya di kanal log
 * `csp` yang berputar 7 hari (09 §4 SEC-023). Query string dibuang agar token
 * di URL tidak ikut tersimpan.
 */
final class CspReportController extends Controller
{
    private const MAX_PAYLOAD_BYTES = 16384;

    private const MAX_REPORTS_PER_REQUEST = 5;

    private const MAX_VALUE_LENGTH = 512;

    public function __invoke(Request $request): Response
    {
        $content = (string) $request->getContent();

        if ($content === '' || strlen($content) > self::MAX_PAYLOAD_BYTES) {
            return response()->noContent();
        }

        $payload = json_decode($content, true);

        foreach (array_slice($this->reports($payload), 0, self::MAX_REPORTS_PER_REQUEST) as $report) {
            Log::channel('csp')->warning('csp.violation', $report);
        }

        return response()->noContent();
    }

    /**
     * @return list<array<string, string|int|null>>
     */
    private function reports(mixed $payload): array
    {
        if (! is_array($payload)) {
            return [];
        }

        if (isset($payload['csp-report']) && is_array($payload['csp-report'])) {
            $payload = [$payload['csp-report']];
        }

        $reports = [];

        foreach ($payload as $item) {
            if (! is_array($item)) {
                continue;
            }

            $body = isset($item['body']) && is_array($item['body']) ? $item['body'] : $item;

            $reports[] = $this->normalize($body);
        }

        return $reports;
    }

    /**
     * @param  array<mixed>  $body
     * @return array<string, string|int|null>
     */
    private function normalize(array $body): array
    {
        $line = $body['line-number'] ?? $body['lineNumber'] ?? null;

        return [
            'document_uri' => $this->uri($body['document-uri'] ?? $body['documentURI'] ?? null),
            'violated_directive' => $this->string($body['violated-directive'] ?? $body['violatedDirective'] ?? null),
            'effective_directive' => $this->string($body['effective-directive'] ?? $body['effectiveDirective'] ?? null),
            'blocked_uri' => $this->uri($body['blocked-uri'] ?? $body['blockedURL'] ?? null),
            'source_file' => $this->uri($body['source-file'] ?? $body['sourceFile'] ?? null),
            'line_number' => is_numeric($line) ? (int) $line : null,
            'disposition' => $this->string($body['disposition'] ?? null),
        ];
    }

    private function string(mixed $value): ?string
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $clean = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '';

        return $clean === '' ? null : mb_substr($clean, 0, self::MAX_VALUE_LENGTH);
    }

    private function uri(mixed $value): ?string
    {
        $value = $this->string($value);

        if ($value === null) {
            return null;
        }

        $parts = parse_url($value);

        if ($parts === false) {
            return $value;
        }

        $scheme = (string) ($parts['scheme'] ?? '');
        $host = (string) ($parts['host'] ?? '');
        $port = isset($parts['port']) ? ':'.(int) $parts['port'] : '';
        $path = (string) ($parts['path'] ?? '');

        $uri = $scheme !== '' ? $scheme.'://'.$host.$port.$path : $path;

        return $uri === '' ? $value : mb_substr($uri, 0, self::MAX_VALUE_LENGTH);
    }
}
