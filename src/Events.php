<?php
declare(strict_types=1);

namespace Pereval;

final class Events extends Service
{
    public function list(int $after = 0, int $limit = 100): array
    {
        return $this->http->request('GET', '/v1/events', null, compact('after', 'limit'));
    }
}
