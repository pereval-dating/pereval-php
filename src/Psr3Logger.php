<?php
declare(strict_types=1);

namespace Pereval;

use Psr\Log\LoggerInterface;

final class Psr3Logger implements Logger
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function log(string $level, string $message, array $context): void
    {
        $this->logger->log($level, $message, $context);
    }
}
