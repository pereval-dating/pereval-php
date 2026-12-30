<?php
declare(strict_types=1);

namespace Pereval;

final class Attributes extends Service
{

    /** List voluntary versioned definitions for manual bindings. */
    public function definitions(): array
    {
        return $this->http->request('GET', '/v2/integration/attribute-definitions');
    }

    /** List partners with published fields or fetch a selected catalog. */
    public function catalogs(?string $partnerId = null): array
    {
        return $this->http->request('GET', '/v2/integration/attribute-catalogs', null, ['partner_id' => $partnerId]);
    }

    /** Read the authenticated platform's profile fields. */
    public function getCatalog(): array
    {
        return $this->http->request('GET', '/v2/integration/attributes');
    }

    /** Replace the authenticated platform's profile fields. */
    public function setCatalog(array $input): array
    {
        return $this->http->request('PUT', '/v2/integration/attributes', $input);
    }

    /** Read your mapping settings and warnings. */
    public function getMappings(): array
    {
        return $this->http->request('GET', '/v2/integration/attribute-mappings');
    }

    /** Replace published fields, common bindings and private rules. */
    public function setMappings(array $input): array
    {
        return $this->http->request('PUT', '/v2/integration/attribute-mappings', $input);
    }

    /** Test one condition against an invented answer. */
    public function preview(array $input): array
    {
        return $this->http->request('POST', '/v2/integration/attribute-mappings/preview', $input);
    }

    /** Read your own member's approved display answers and revision. */
    public function getAnswers($localId): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment((string) $localId) . '/attributes');
    }

    /** Replace only your own member's optional answers. */
    public function setAnswers($localId, array $input): array
    {
        return $this->http->request('PUT', '/v2/members/' . $this->segment((string) $localId) . '/attributes', $input);
    }

    /**
     * Request a feed with localized profile fields and optional search conditions.
     * @param bool|null $profileVideoPlayback
     */
    public function feed($localId, array $input, ?string $requestRef = null, $profileVideoPlayback = null): array
    {
        return $this->http->request(
            'POST', '/v2/members/' . $this->segment((string) $localId) . '/attribute-feed',
            $this->feedFilters($input), [],
            ['X-Feed-Request-Ref' => $requestRef] + $this->playbackHeaders($profileVideoPlayback)
        );
    }
}
