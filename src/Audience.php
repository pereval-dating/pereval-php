<?php
declare(strict_types=1);

namespace Pereval;

/**
 * Check attribute_audience and photo_proof before editing proof requirements.
 * Set confirm_photo_proof explicitly when adding, keeping or removing such rules.
 */
final class Audience extends Service
{

    /** Read your platform's mandatory audience rules. */
    public function getPartner(): array
    {
        return $this->http->request('GET', '/v2/integration/audience');
    }

    /** Replace your platform's mandatory audience rules. */
    public function setPartner(array $input): array
    {
        return $this->http->request('PUT', '/v2/integration/audience', $input);
    }

    /** Read one of your members' additional audience rules. */
    public function getMember($localId): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment((string) $localId) . '/audience');
    }

    /** Replace one member's additional audience rules. */
    public function setMember($localId, array $input): array
    {
        return $this->http->request('PUT', '/v2/members/' . $this->segment((string) $localId) . '/audience', $input);
    }
}
