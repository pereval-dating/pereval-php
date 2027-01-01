<?php
declare(strict_types=1);

namespace Pereval;

/** @internal */
final class Http
{
    public const MAX_BYTES = 15 * 1024 * 1024;
    public const MAX_MEDIA_BYTES = 21 * 1024 * 1024;

    private ?Logger $logger;
    private string $origin;
    private string $apiKey;
    private string $mcpKey;
    private string $commerceKey;
    private Transport $transport;

    public function __construct(string $apiKey, string $origin, string $commerceKey, Transport $transport, ?Logger $logger = null, string $mcpKey = '')
    {
        $origin = rtrim($origin, '/');
        if (!filter_var($origin, FILTER_VALIDATE_URL) || !preg_match('~^https://[^/?#@]+$~D', $origin)
            || strpbrk($apiKey . $mcpKey, "\r\n") !== false
            || (trim($apiKey) === '' && trim($mcpKey) === '')) {
            throw new \InvalidArgumentException('Expected an HTTPS origin and an API or MCP key');
        }
        $this->apiKey = $apiKey;
        $this->mcpKey = $mcpKey;
        $this->origin = $origin;
        $this->commerceKey = $commerceKey;
        $this->transport = $transport;
        $this->logger = $logger;
    }

    public function request(string $method, string $path, ?array $body = null, array $query = [], array $headers = [], array $mediaTypes = []): array
    {
        $probe = in_array($path, ['/healthz', '/readyz'], true);
        if (!$probe && $path !== '/mcp/demo' && strpos($path, '/v2/media/video/') !== 0) {
            $key = $path === '/mcp' ? $this->mcpKey : $this->apiKey;
            if (trim($key) === '') {
                throw new \LogicException($path === '/mcp' ? 'Missing MCP key' : 'Missing API key');
            }
            $headers['Authorization'] = 'Bearer ' . $key;
        }
        $paid = in_array($path, ['/v2/commerce/superlikes', '/v2/commerce/superlikes/resolve'], true);
        if ($paid) {
            $ref = $headers['X-Action-Ref'] ?? '';
            if ($ref === '' || $ref !== trim($ref) || strlen($ref) > 128) {
                throw new \InvalidArgumentException('Invalid superlike action reference');
            }
        }
        if ($paid || $path === '/v2/commerce/orders') {
            if (trim($this->commerceKey) === '') {
                throw new \LogicException('Missing commerce key');
            }
            $headers['X-Commerce-Key'] = $this->commerceKey;
        }
        $lines = ['Content-Type: application/json'];
        foreach ($headers as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (preg_match('/[\x00-\x1f\x7f]/', $value)) {
                throw new \InvalidArgumentException('Invalid header value');
            }
            $lines[] = "$key: $value";
        }
        foreach ($query as $key => $value) {
            if (is_bool($value)) {
                $query[$key] = $value ? 'true' : 'false';
            }
        }
        $params = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $url = $this->origin . $path . ($params === '' ? '' : '?' . $params);
        $payload = $body === null ? null : json_encode((object) $body, JSON_THROW_ON_ERROR);
        $start = hrtime(true);
        $status = null;
        $level = 'error';
        try {
            $response = $this->transport->send($method, $url, $lines, $payload);
            [$status, $mime, $raw] = $response;
            if ($status >= 300 && $status < 500) {
                $level = 'warning';
            }
            if ($mediaTypes !== [] && in_array($status, [200, 206], true)) {
                $type = strtolower(trim(explode(';', $mime)[0]));
                if (!in_array($type, $mediaTypes, true) || ($method !== 'HEAD' && $raw === '') || strlen($raw) > self::MAX_MEDIA_BYTES) {
                    throw new \UnexpectedValueException('Invalid media response');
                }
                $result = ['bytes' => $raw, 'content_type' => $type, 'status' => $status, 'headers' => $response[3] ?? []];
            } else {
                $result = $this->decode($status, $mime, $raw, $path, $probe);
                if ($paid && $status !== 200) {
                    throw new \UnexpectedValueException('Invalid superlike receipt status');
                }
                if ($status === 204 && $method === 'DELETE' && preg_match('~^/v2/members/[^/]+$~D', $path)) {
                    $received = array_change_key_case($response[3] ?? []);
                    if (($received['x-deletion-ignored'] ?? '') === 'true') {
                        $result['ignored'] = true;
                    } elseif (!empty($received['x-deletion-id'])) {
                        $result['deletion_id'] = $received['x-deletion-id'];
                    }
                }
            }
            $level = 'info';
            return $result;
        } finally {
            if ($this->logger !== null) {
                try {
                    // Never include URLs, request/response fields or exception messages.
                    $this->logger->log($level, 'Pereval HTTP request', [
                        'method' => $method,
                        'status' => $status,
                        'duration_ms' => round((hrtime(true) - $start) / 1e6, 2),
                    ]);
                } catch (\Throwable $ignored) {
                    // Logging failures must not invalidate a completed write or mask an error.
                }
            }
        }
    }

    private function decode(int $status, string $mime, string $raw, string $path, bool $probe): array
    {
        if (strlen($raw) > self::MAX_BYTES) {
            throw new \RuntimeException('Response exceeds 15 MiB');
        }
        if ($status < 200 || $status >= 300) {
            $error = json_decode($raw, true);
            throw new ApiException(
                $status,
                is_string($error['error'] ?? null) ? $error['error'] : '',
                is_string($error['message'] ?? null) ? $error['message'] : '',
                is_array($error) ? $error : []
            );
        }
        if ($probe) {
            if ($raw !== 'ok') {
                throw new \UnexpectedValueException('Unexpected health response');
            }
            return [];
        }
        if (preg_match('~^/v2/members/[^/]+/photos/[^/]+/[^/]+$~D', $path)) {
            $type = strtolower(trim(explode(';', $mime)[0]));
            if ($status !== 200 || !in_array($type, ['image/jpeg', 'image/webp', 'image/gif', 'image/png', 'image/svg+xml'], true)
                || $raw === '') {
                throw new \UnexpectedValueException('Invalid image response');
            }
            return ['content_type' => $type, 'bytes' => $raw];
        }
        if ($status === 204) {
            return [];
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        if (!is_array($data)) {
            throw new \UnexpectedValueException('Expected JSON object or array');
        }
        return $data;
    }
}
