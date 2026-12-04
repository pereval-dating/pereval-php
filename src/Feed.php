<?php
declare(strict_types=1);

namespace Pereval;

final class Feed extends Service
{
    public function list(string $id, array $filters = [], ?string $requestRef = null): array
    {
        return $this->http->request(
            'GET',
            '/v1/members/' . $this->segment($id) . '/feed',
            null, $filters, ['X-Feed-Request-Ref' => $requestRef]
        );
    }
}
