<?php
declare(strict_types=1);

namespace Pereval;

use Symfony\Contracts\HttpClient\HttpClientInterface;

final class SymfonyTransport implements Transport
{
    private HttpClientInterface $client;

    public function __construct(HttpClientInterface $client)
    {
        $this->client = $client;
    }

    public function send(string $method, string $url, array $headers, ?string $body): array
    {
        $options = [
            'headers' => $headers,
            'max_redirects' => 0,
            'max_duration' => 20,
            'buffer' => false,
        ];
        if ($body !== null) {
            $options['body'] = $body;
        }
        $response = $this->client->request($method, $url, $options);
        $raw = '';
        try {
            $status = $response->getStatusCode();
            $received = $response->getHeaders(false);
            $mime = $received['content-type'][0] ?? '';
            foreach ($this->client->stream($response) as $chunk) {
                $bytes = $chunk->getContent();
                if (strlen($raw) + strlen($bytes) > Http::MAX_MEDIA_BYTES) {
                    throw new \RuntimeException('Response exceeds 21 MiB');
                }
                $raw .= $bytes;
            }
            return [$status, $mime, $raw, array_map(static fn(array $values): string => implode(', ', $values), $received)];
        } catch (\Throwable $e) {
            $response->cancel();
            throw $e;
        }
    }
}
