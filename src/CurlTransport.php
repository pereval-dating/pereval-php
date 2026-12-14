<?php
declare(strict_types=1);

namespace Pereval;

final class CurlTransport implements Transport
{
    public function send(string $method, string $url, array $headers, ?string $body): array
    {
        if (!function_exists('curl_init')) {
            throw new \LogicException('Enable ext-curl or pass a custom Pereval transport');
        }
        $curl = curl_init($url);
        if ($curl === false) {
            throw new \RuntimeException('Cannot initialize cURL');
        }
        $result = '';
        $responseHeaders = [];
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_NOBODY => $method === 'HEAD',
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders): int {
                if (strpos($line, 'HTTP/') === 0) {
                    $responseHeaders = [];
                } elseif (strpos($line, ':') !== false) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($name))] = trim($value);
                }
                return strlen($line);
            },
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$result): int {
                if (strlen($result) + strlen($chunk) > Http::MAX_MEDIA_BYTES) {
                    return 0;
                }
                $result .= $chunk;
                return strlen($chunk);
            },
        ];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = $body;
        }
        if (!curl_setopt_array($curl, $options) || curl_exec($curl) === false) {
            throw new \RuntimeException('Pereval transport error: ' . curl_error($curl), curl_errno($curl));
        }
        return [curl_getinfo($curl, CURLINFO_HTTP_CODE), (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE), $result, $responseHeaders];
    }
}
