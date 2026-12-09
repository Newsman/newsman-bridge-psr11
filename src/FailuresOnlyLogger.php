<?php

declare(strict_types=1);

namespace Newsman\Bridge\Psr11;

/**
 * Passes on warnings and errors only: the client logs every call (level "debug" or "info"
 * when it worked), which is too much for the log of an application.
 */
final class FailuresOnlyLogger
{
    private const QUIET = ['debug' => true, 'info' => true, 'notice' => true];

    private object $logger;

    /**
     * @param object $logger Any object with a log($level, $message, array $context) method
     */
    public function __construct(object $logger)
    {
        $this->logger = $logger;
    }

    /**
     * @param mixed                $level
     * @param mixed                $message
     * @param array<string, mixed> $context
     */
    public function log($level, $message, array $context = []): void
    {
        if (is_scalar($level) && isset(self::QUIET[strtolower((string) $level)])) {
            return;
        }
        $this->logger->log($level, $message, $context);
    }
}
