<?php
declare(strict_types=1);

namespace Pereval;

final class Likes extends Service
{
    public function create(array $like, ?string $actionRef = null): array
    {
        return $this->http->request('POST', '/v1/likes', $like, [], ['X-Action-Ref' => $actionRef]);
    }

    public function withdraw(string $from, string $to, ?string $actionRef = null): array
    {
        return $this->http->request(
            'DELETE',
            '/v1/likes/' . $this->segment($to),
            null, compact('from'), ['X-Action-Ref' => $actionRef]
        );
    }

    public function undoDislike(string $from, string $to, ?string $actionRef = null): array
    {
        return $this->http->request(
            'DELETE',
            '/v1/dislikes/' . $this->segment($to),
            null, compact('from'), ['X-Action-Ref' => $actionRef]
        );
    }

    public function dislike(string $from, string $to): array
    {
        return $this->http->request('POST', '/v1/dislikes', compact('from', 'to'));
    }

    public function dislikeBatch(array $items): array
    {
        return $this->http->request('POST', '/v1/dislikes', compact('items'));
    }

    public function list(string $id, ?int $limit = null): array
    {
        return $this->http->request('GET', '/v1/members/' . $this->segment($id) . '/likes', null, compact('limit'));
    }
}
