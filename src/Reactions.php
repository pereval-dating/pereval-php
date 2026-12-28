<?php
declare(strict_types=1);

namespace Pereval;

final class Reactions extends Service
{

    /** Record a single like or pass with a durable receipt. */
    public function submit(array $input): array
    {
        return $this->http->request('POST', '/v2/reaction-operations', $input);
    }

    /** Look up a committed reaction without submitting it again. */
    public function receipt(string $id): array
    {
        return $this->http->request('GET', '/v2/reaction-operations/' . $this->segment((string) $id));
    }
}
