<?php
declare(strict_types=1);

namespace Pereval;

final class Commerce extends Service
{
    /** Send a paid superlike. A new decision requires a fresh reference. */
    public function sendSuperlike(array $like, string $actionRef): array
    {
        if (($like['super'] ?? null) !== true) {
            throw new \InvalidArgumentException('Expected super: true');
        }
        $receipt = $this->http->request('POST', '/v2/commerce/superlikes', $like, [], ['X-Action-Ref' => $actionRef]);
        return $this->validateReceipt($receipt, false);
    }

    /** Finalize an uncertain send. Only cancelled authorizes a refund. */
    public function resolveSuperlike(string $actionRef): array
    {
        $receipt = $this->http->request('POST', '/v2/commerce/superlikes/resolve', [], [], ['X-Action-Ref' => $actionRef]);
        return $this->validateReceipt($receipt, true);
    }

    private function validateReceipt(array $data, bool $resolve): array
    {
        $hasMatch = array_key_exists('match_id', $data);
        if ($resolve && ($data['status'] ?? '') === 'cancelled' && !array_key_exists('matched', $data) && !$hasMatch) {
            return $data;
        }
        if (($resolve ? ($data['status'] ?? '') !== 'applied' : array_key_exists('status', $data))
            || ($data['matched'] ?? null) !== $hasMatch) {
            throw new \UnexpectedValueException('Invalid superlike receipt');
        }
        if ($hasMatch && (!is_string($data['match_id'])
            || !preg_match('/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/iD', $data['match_id'])
            || $data['match_id'] === '00000000-0000-0000-0000-000000000000')) {
            throw new \UnexpectedValueException('Invalid superlike match ID');
        }
        return $data;
    }

    public function catalog(): array
    {
        return $this->http->request('GET', '/v2/commerce/catalog');
    }

    public function balance(): array
    {
        return $this->http->request('GET', '/v2/commerce/balance');
    }

    public function quote(string $member, string $sku, int $quantity): array
    {
        return $this->http->request('POST', '/v2/commerce/quotes', compact('member', 'sku', 'quantity'));
    }

    public function order(string $quoteId, string $externalOrderRef): array
    {
        return $this->http->request(
            'POST',
            '/v2/commerce/orders',
            ['quote_id' => $quoteId, 'external_order_ref' => $externalOrderRef]
        );
    }

    public function grants(string $id): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment($id) . '/entitlements');
    }

    public function incognito(string $id): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment($id) . '/incognito');
    }

    public function setIncognito(string $id, bool $enabled): array
    {
        return $this->http->request('PUT', '/v2/members/' . $this->segment($id) . '/incognito', compact('enabled'));
    }

    public function boost(string $id): array
    {
        return $this->http->request('GET', '/v2/members/' . $this->segment($id) . '/boost');
    }

    public function setDelivery(string $format, bool $enabled): array
    {
        return $this->http->request('PUT', '/v2/commerce/delivery', compact('format', 'enabled'));
    }
}
