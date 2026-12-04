<?php
declare(strict_types=1);

namespace Pereval;

interface Logger
{
    /** Only HTTP metadata is passed. Levels are info, warning and error. */
    public function log(string $level, string $message, array $context): void;
}
