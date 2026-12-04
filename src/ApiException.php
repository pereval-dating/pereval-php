<?php
declare(strict_types=1);

namespace Pereval;

final class ApiException extends \RuntimeException
{
    public string $error;
    public string $detail;

    public function __construct(int $status, string $error, string $detail)
    {
        $this->error = $error;
        $this->detail = $detail;
        parent::__construct("Pereval HTTP $status $error", $status);
    }
}
