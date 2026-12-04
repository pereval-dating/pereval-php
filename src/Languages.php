<?php
declare(strict_types=1);

namespace Pereval;

final class Languages extends Service
{
    public function list(): array
    {
        return $this->http->request('GET', '/v1/languages');
    }
}
