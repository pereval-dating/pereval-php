<?php
declare(strict_types=1);

namespace Pereval;

interface Transport
{
    /** @return array{0:int,1:string,2:string,3?:array<string,string>} Status, MIME, bytes and optional headers */
    public function send(string $method, string $url, array $headers, ?string $body): array;
}
