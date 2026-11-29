<?php

declare(strict_types=1);

namespace App\Logging;

use Illuminate\Log\Logger;
use Monolog\Logger as Monolog;

/**
 * Memasang RedactSecrets pada kanal file (single/daily) yang tidak mendukung
 * kunci `processors` di config/logging.php.
 */
final class RedactSecretsTap
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if ($monolog instanceof Monolog) {
            $monolog->pushProcessor(new RedactSecrets);
        }
    }
}
