<?php
declare(strict_types=1);

namespace Pereval;

final class Matches extends Service
{
    public function list(string $id): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment($id) . '/matches');
    }

    public function end(string $match, string $by, bool $erase = false, int $cooldownDays = 30): array
    {
        return $this->http->request(
            'DELETE',
            '/v2/matches/' . $this->segment($match),
            null, ['by' => $by, 'erase' => $erase, 'cooldown_days' => $cooldownDays]
        );
    }

    public function clearHistory(string $match, string $as): array
    {
        return $this->http->request('POST', '/v2/matches/' . $this->segment($match) . '/clear', compact('as'));
    }

    public function capabilities(string $match, string $viewer): array
    {
        return $this->http->request('GET', '/v2/matches/' . $this->segment($match) . '/capabilities', null, ['as' => $viewer]);
    }
}
