<?php
declare(strict_types=1);

namespace Pereval;

final class Photos extends Service
{
    public function createCheck(string $ref, string $lang, string $returnUrl, array $photos): array
    {
        return $this->http->request(
            'POST',
            '/v1/photo-checks',
            compact('ref', 'lang', 'photos') + ['return_url' => $returnUrl]
        );
    }

    public function getCheck(string $id): array
    {
        return $this->http->request('GET', '/v1/photo-checks/' . $this->segment($id));
    }

    public function browse(string $viewer, string $peer, string $key): array
    {
        return $this->http->request(
            'GET',
            '/v1/members/' . $this->segment($viewer) . '/photos/' . $this->segment($peer) . '/' . $this->segment($key)
        );
    }
}
