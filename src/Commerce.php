<?php
declare(strict_types=1);

namespace Pereval;

final class Commerce extends Service
{
    public function catalog(): array
    {
        return $this->http->request('GET', '/v1/commerce/catalog');
    }

    public function balance(): array
    {
        return $this->http->request('GET', '/v1/commerce/balance');
    }

    public function quote(string $member, string $sku, int $quantity): array
    {
        return $this->http->request('POST', '/v1/commerce/quotes', compact('member', 'sku', 'quantity'));
    }

    public function order(string $quoteId, string $externalOrderRef): array
    {
        return $this->http->request(
            'POST',
            '/v1/commerce/orders',
            ['quote_id' => $quoteId, 'external_order_ref' => $externalOrderRef]
        );
    }

    public function grants(string $id): array
    {
        return $this->http->request('GET', '/v1/members/' . $this->segment($id) . '/entitlements');
    }

    public function incognito(string $id): array
    {
        return $this->http->request('GET', '/v1/members/' . $this->segment($id) . '/incognito');
    }

    public function setIncognito(string $id, bool $enabled): array
    {
        return $this->http->request('PUT', '/v1/members/' . $this->segment($id) . '/incognito', compact('enabled'));
    }

    public function boost(string $id): array
    {
        return $this->http->request('GET', '/v1/members/' . $this->segment($id) . '/boost');
    }

    public function setDelivery(string $format, bool $enabled): array
    {
        return $this->http->request('PUT', '/v1/commerce/delivery', compact('format', 'enabled'));
    }
}
