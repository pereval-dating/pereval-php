<?php
declare(strict_types=1);

namespace Pereval;

final class Moderation extends Service
{
    public function block(string $from, string $to, bool $erase = false): array
    {
        return $this->http->request('POST', '/v2/blocks', compact('from', 'to', 'erase'));
    }

    public function report(string $from, string $to, string $reason, string $comment = ''): array
    {
        return $this->http->request('POST', '/v2/reports', compact('from', 'to', 'reason', 'comment'));
    }

    public function blocks($localId, ?string $after = null): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment((string) $localId) . '/blocks', null, ['after' => $after]);
    }

    public function unblock($localId, string $blockId): array
    {
        return $this->http->request('DELETE', '/v2/members/' . $this->segment((string) $localId) . '/blocks/' . $this->segment($blockId));
    }

    public function member($localId): array
    {
        return $this->http->request('GET', '/v2/moderation/member', null, ['local_id' => $localId]);
    }

    public function memberAction(array $input): array
    {
        return $this->http->request('POST', '/v2/moderation/member', $input);
    }

    public function cases(?string $state = null, ?int $offset = null): array
    {
        return $this->http->request('GET', '/v2/moderation/cases', null, ['state' => $state, 'offset' => $offset]);
    }

    public function evidence(string $caseId): array
    {
        return $this->http->request('POST', '/v2/moderation/cases/' . $this->segment($caseId) . '/evidence');
    }

    public function material(string $caseId, string $itemId): array
    {
        return $this->http->request('POST', '/v2/moderation/cases/' . $this->segment($caseId) . '/materials/' . $this->segment($itemId));
    }

    public function context(string $caseId, string $itemId, string $reason): array
    {
        return $this->http->request('POST', '/v2/moderation/cases/' . $this->segment($caseId) . '/materials/' . $this->segment($itemId) . '/context', ['reason' => $reason]);
    }

    public function act(array $input): array
    {
        return $this->http->request('POST', '/v2/moderation/actions', $input);
    }

    public function reportItem(array $input): array
    {
        return $this->http->request('POST', '/v2/reports', $input);
    }
}
