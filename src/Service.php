<?php
declare(strict_types=1);

namespace Pereval;

/** @internal */
abstract class Service
{
    protected Http $http;

    final public function __construct(Http $http)
    {
        $this->http = $http;
    }

    protected function segment(string $id): string
    {
        if (in_array($id, ['', '.', '..'], true)) {
            throw new \InvalidArgumentException('Invalid path segment');
        }
        return rawurlencode($id);
    }
}
