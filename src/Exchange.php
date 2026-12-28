<?php
declare(strict_types=1);

namespace Pereval;

final class Exchange extends Service
{

    /** Read your platform's exchange settings. */
    public function get(): array
    {
        return $this->http->request('GET', '/v2/integration/exchange');
    }

    /** Replace the list of platforms allowed to exchange profiles with yours. */
    public function set(array $input): array
    {
        return $this->http->request('PUT', '/v2/integration/exchange', $input);
    }
}
