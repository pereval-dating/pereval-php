<?php
declare(strict_types=1);

namespace Pereval;

final class Health extends Service
{
    public function live(): array
    {
        return $this->http->request('GET', '/healthz');
    }

    public function ready(): array
    {
        return $this->http->request('GET', '/readyz');
    }
}
