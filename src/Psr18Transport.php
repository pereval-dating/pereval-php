<?php
declare(strict_types=1);

namespace Pereval;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class Psr18Transport implements Transport
{
    private ClientInterface $client;
    private RequestFactoryInterface $requests;
    private StreamFactoryInterface $streams;

    public function __construct(ClientInterface $client, RequestFactoryInterface $requests, StreamFactoryInterface $streams)
    {
        $this->client = $client;
        $this->requests = $requests;
        $this->streams = $streams;
    }

    public function send(string $method, string $url, array $headers, ?string $body): array
    {
        $request = $this->requests->createRequest($method, $url);
        foreach ($headers as $line) {
            [$name, $value] = explode(':', $line, 2);
            $request = $request->withAddedHeader($name, ltrim($value));
        }
        if ($body !== null) {
            $request = $request->withBody($this->streams->createStream($body));
        }

        $response = $this->client->sendRequest($request);
        $stream = $response->getBody();
        $raw = '';
        try {
            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            while (!$stream->eof()) {
                $chunk = $stream->read(8192);
                if ($chunk === '' && !$stream->eof()) {
                    throw new \RuntimeException('Response stream stalled');
                }
                if (strlen($raw) + strlen($chunk) > Http::MAX_MEDIA_BYTES) {
                    throw new \RuntimeException('Response exceeds 21 MiB');
                }
                $raw .= $chunk;
            }
        } finally {
            $stream->close();
        }
        $received = [];
        foreach ($response->getHeaders() as $name => $values) {
            $received[strtolower($name)] = implode(', ', $values);
        }
        return [$response->getStatusCode(), $response->getHeaderLine('Content-Type'), $raw, $received];
    }
}
