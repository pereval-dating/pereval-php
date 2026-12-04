<?php
declare(strict_types=1);

namespace Pereval;

final class Messages extends Service
{
    public function send(string $match, array $message): array
    {
        return $this->http->request('POST', '/v1/matches/' . $this->segment($match) . '/messages', $message);
    }

    public function list(string $match, string $as, ?string $before = null, ?int $limit = null): array
    {
        return $this->http->request(
            'GET',
            '/v1/matches/' . $this->segment($match) . '/messages',
            null, compact('as', 'before', 'limit')
        );
    }

    public function markRead(string $match, string $as, string $upTo): array
    {
        return $this->http->request(
            'POST',
            '/v1/matches/' . $this->segment($match) . '/read',
            ['as' => $as, 'up_to' => $upTo]
        );
    }
}
