<?php
declare(strict_types=1);

namespace Pereval;

final class Likes extends Service
{
    public function create(array $like, ?string $actionRef = null): array
    {
        return $this->http->request('POST', '/v2/likes', $like, [], ['X-Action-Ref' => $actionRef]);
    }

    public function withdraw(string $from, string $to, ?string $actionRef = null): array
    {
        return $this->http->request(
            'DELETE',
            '/v2/likes/' . $this->segment($to),
            null, compact('from'), ['X-Action-Ref' => $actionRef]
        );
    }

    public function undoDislike(string $from, string $to, ?string $actionRef = null): array
    {
        return $this->http->request(
            'DELETE',
            '/v2/dislikes/' . $this->segment($to),
            null, compact('from'), ['X-Action-Ref' => $actionRef]
        );
    }

    public function dislike(string $from, string $to): array
    {
        return $this->http->request('POST', '/v2/dislikes', compact('from', 'to'));
    }

    public function dislikeBatch(array $items): array
    {
        return $this->http->request('POST', '/v2/dislikes', compact('items'));
    }

    /** @param bool|null $profileVideoPlayback */
    public function list(string $id, ?int $limit = null, $profileVideoPlayback = null): array
    {
        return $this->http->request(
            'GET', '/v2/members/' . $this->segment($id) . '/likes',
            null, compact('limit'), $this->playbackHeaders($profileVideoPlayback)
        );
    }

    /**
     * Open a like notification or find the resulting match.
     * @param bool|null $profileVideoPlayback
     */
    public function incoming($localId, string $networkId, $profileVideoPlayback = null): array
    {
        return $this->http->request(
            'GET', '/v2/members/' . $this->segment((string) $localId) . '/likes/' . $this->segment($networkId),
            null, [], $this->playbackHeaders($profileVideoPlayback)
        );
    }

    /**
     * Supports direction, count_only, limit and cursor.
     * @param bool|null $profileVideoPlayback
     */
    public function page(string $localId, array $filters, $profileVideoPlayback = null): array
    {
        return $this->http->request(
            'GET', '/v2/members/' . $this->segment($localId) . '/likes',
            null, $filters, $this->playbackHeaders($profileVideoPlayback)
        );
    }

    /** Supports local_id and include=profile. */
    public function withdrawWithOptions(string $networkId, array $filters, ?string $actionRef = null): array
    {
        return $this->http->request(
            'DELETE', '/v2/likes/' . $this->segment($networkId),
            null, $filters, ['X-Action-Ref' => $actionRef]
        );
    }

    /** Supports local_id and include=profile. */
    public function undoDislikeWithOptions(string $networkId, array $filters, ?string $actionRef = null): array
    {
        return $this->http->request(
            'DELETE', '/v2/dislikes/' . $this->segment($networkId),
            null, $filters, ['X-Action-Ref' => $actionRef]
        );
    }

    /** Request per-item results for a batch of passes. */
    public function dislikePartial(array $items): array
    {
        return $this->http->request(
            'POST', '/v2/dislikes',
            compact('items'), ['partial' => true]
        );
    }
}
