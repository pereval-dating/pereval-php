<?php
declare(strict_types=1);

namespace Pereval;

final class Moderation extends Service
{
    public function block(string $from, string $to, bool $erase = false): array
    {
        return $this->http->request('POST', '/v1/blocks', compact('from', 'to', 'erase'));
    }

    public function report(string $from, string $to, string $reason, string $comment = ''): array
    {
        return $this->http->request('POST', '/v1/reports', compact('from', 'to', 'reason', 'comment'));
    }
}
