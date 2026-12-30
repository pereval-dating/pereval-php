<?php
declare(strict_types=1);

namespace Pereval;

final class Feed extends Service
{
    /** @param bool|null $profileVideoPlayback */
    public function list(string $id, array $filters = [], ?string $requestRef = null, $profileVideoPlayback = null): array
    {
        $filters = $this->feedFilters($filters);
        if (isset($filters['countries']) && is_array($filters['countries'])) {
            if (!$filters['countries']) {
                throw new \InvalidArgumentException('Expected a non-empty list of country codes');
            }
            foreach ($filters['countries'] as $code) {
                if (!is_string($code) || strpos($code, ',') !== false) {
                    throw new \InvalidArgumentException('Supply one country code per element');
                }
            }
            $filters['countries'] = implode(',', $filters['countries']);
        }
        return $this->http->request(
            'GET',
            '/v2/members/' . $this->segment($id) . '/feed',
            null, $filters, ['X-Feed-Request-Ref' => $requestRef] + $this->playbackHeaders($profileVideoPlayback)
        );
    }
}
