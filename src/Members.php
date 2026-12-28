<?php
declare(strict_types=1);

namespace Pereval;

final class Members extends Service
{
    /** @param string|int $id */
    public function upsert($id, array $profile): array
    {
        return $this->http->request('PUT', '/v2/members/' . $this->segment((string) $id), $profile);
    }

    public function upsertBatch(array $items): array
    {
        return $this->http->request('PUT', '/v2/members', compact('items'));
    }

    public function touchBatch(array $externalIds): array
    {
        return $this->http->request('POST', '/v2/activity', ['local_ids' => $externalIds]);
    }

    public function deactivate(string $id): array
    {
        return $this->http->request('POST', '/v2/members/' . $this->segment($id) . '/deactivate');
    }

    public function restore(string $id): array
    {
        return $this->http->request('POST', '/v2/members/' . $this->segment($id) . '/restore');
    }

    public function reinstate(string $id): array
    {
        return $this->http->request('POST', '/v2/members/' . $this->segment($id) . '/reinstate');
    }

    public function touch(string $id): array
    {
        return $this->http->request('POST', '/v2/members/' . $this->segment($id) . '/active');
    }

    public function remove(string $id, string $reason): array
    {
        return $this->http->request('DELETE', '/v2/members/' . $this->segment($id), null, compact('reason'));
    }

    public function patch($localId, array $changes): array
    {
        return $this->http->request('PATCH', '/v2/members/' . $this->segment((string) $localId), $changes);
    }

    /** Reconcile your own profiles in this environment. */
    public function summaries(array $filters = []): array
    {
        return $this->http->request('GET', '/v2/members', null, $filters);
    }

    /** Check the current moderation decision for your own member. */
    public function status($localId): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment((string) $localId) . '/status');
    }

    /** Counts for the home screen without downloading profiles or conversations. */
    public function counters($localId): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment((string) $localId) . '/counters');
    }

    /** Supports network_id, requested_at and reason. */
    public function removeWithOptions(string $localId, array $filters): array
    {
        return $this->http->request(
            'DELETE', '/v2/members/' . $this->segment($localId),
            null, $filters
        );
    }
}
