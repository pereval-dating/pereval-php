<?php
declare(strict_types=1);

namespace Pereval;

/** Member overrides. Use Integration to configure the whole platform. */
final class Actions extends Service
{
    /** @param string|int $localId */
    public function getMember($localId): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment((string) $localId) . '/actions');
    }

    /** Replace settings using network_id and revision from getMember. */
    public function setMember($localId, array $input): array
    {
        // PHP decodes an empty JSON object as an empty associative array.
        if (isset($input['actions']) && $input['actions'] === []) {
            $input['actions'] = new \stdClass();
        }
        return $this->http->request('PUT', '/v2/members/' . $this->segment((string) $localId) . '/actions', $input);
    }
}
