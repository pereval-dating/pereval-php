<?php
declare(strict_types=1);

namespace Pereval;

final class Integration extends Service
{
    public function get(): array
    {
        return $this->http->request('GET', '/v2/integration');
    }

    public function update(array $settings): array
    {
        if (isset($settings['capabilities'])) {
            $settings['capabilities'] = (object) $settings['capabilities'];
        }
        return $this->http->request('PATCH', '/v2/integration', $settings);
    }
}
