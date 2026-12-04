<?php
declare(strict_types=1);

namespace Pereval;

/** Adapt a function taking (next, method, url, headers, body) to Middleware. */
final class CallableMiddleware implements Middleware
{
    private \Closure $handler;

    public function __construct(callable $handler)
    {
        $this->handler = \Closure::fromCallable($handler);
    }

    public function wrap(Transport $next): Transport
    {
        return new class($next, $this->handler) implements Transport {
            private Transport $next;
            private \Closure $handler;

            public function __construct(Transport $next, \Closure $handler)
            {
                $this->next = $next;
                $this->handler = $handler;
            }

            public function send(string $method, string $url, array $headers, ?string $body): array
            {
                return ($this->handler)($this->next, $method, $url, $headers, $body);
            }
        };
    }
}
