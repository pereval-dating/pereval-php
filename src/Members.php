<?php
declare(strict_types=1);

namespace Pereval;

final class Members extends Service
{
    public function upsert(string $id, array $profile): array
    {
        return $this->http->request('PUT', '/v1/members/' . $this->segment($id), $profile);
    }

    public function upsertBatch(array $items): array
    {
        return $this->http->request('PUT', '/v1/members', compact('items'));
    }

    public function touchBatch(array $externalIds): array
    {
        return $this->http->request('POST', '/v1/activity', ['external_ids' => $externalIds]);
    }

    public function deactivate(string $id): array
    {
        return $this->http->request('POST', '/v1/members/' . $this->segment($id) . '/deactivate');
    }

    public function restore(string $id): array
    {
        return $this->http->request('POST', '/v1/members/' . $this->segment($id) . '/restore');
    }

    public function reinstate(string $id): array
    {
        return $this->http->request('POST', '/v1/members/' . $this->segment($id) . '/reinstate');
    }

    public function touch(string $id): array
    {
        return $this->http->request('POST', '/v1/members/' . $this->segment($id) . '/active');
    }

    public function remove(string $id, string $reason): array
    {
        return $this->http->request('DELETE', '/v1/members/' . $this->segment($id), null, compact('reason'));
    }
}
