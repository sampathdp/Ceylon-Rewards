<?php

declare(strict_types=1);

namespace App\Shared\Logging;

use Illuminate\Log\Logger;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\Logger as Monolog;

/**
 * Channel `tap` (config/logging.php): redacts sensitive keys on every channel and,
 * for channels that ask for it (`'json' => true`), writes one JSON object per line
 * so log shippers can index fields instead of parsing text.
 */
final class StructuredLogging
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        // Processors run for the whole logger, so the redaction cannot be bypassed per handler.
        if (! $monolog instanceof Monolog) {
            return;
        }

        $monolog->pushProcessor(new RedactSensitiveData);

        if (! (bool) config('logging.json', false)) {
            return;
        }

        foreach ($monolog->getHandlers() as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $handler->setFormatter(new JsonFormatter(JsonFormatter::BATCH_MODE_NEWLINES, appendNewline: true));
            }
        }
    }
}
