<?php
declare(strict_types=1);

namespace Pereval;

final class Capabilities extends Service
{
    public function get(): array
    {
        return $this->http->request('GET', '/v1/capabilities');
    }
}
