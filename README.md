# Pereval PHP SDK

[![Version](https://img.shields.io/packagist/v/pereval-dating/pereval-php)](https://packagist.org/packages/pereval-dating/pereval-php)
[![Tests](https://github.com/pereval-dating/pereval-php/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/pereval-dating/pereval-php/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](https://github.com/pereval-dating/pereval-php/blob/main/LICENSE)
[API documentation](https://pereval.dating/en/docs/) · [API reference](https://pereval.dating/en/docs/reference/)

Integrate a dating site with the [Pereval partner API](https://pereval.dating/en/docs/).
The SDK covers the 53 HTTP operations in protocol 1.3.0, including optional commerce, authenticated media and signed webhooks.

## Install

Requires PHP 7.4 or 8.x with JSON. The default transport requires cURL. Use a [supported PHP release](https://www.php.net/supported-versions.php) in production. Older versions are compatibility targets only. No framework, background daemon or third-party PHP library is required.

```sh
composer require pereval-dating/pereval-php
```

For Symfony service registration, signed webhook controllers and Messenger, see
[pereval-symfony](https://github.com/pereval-dating/pereval-symfony).

Without Composer, extract the ZIP outside the web root and load `autoload.php` from the extracted directory instead of `vendor/autoload.php`.

## First request

Keep credentials on the server. Use a sandbox key and run `php examples/quickstart.php` with `PEREVAL_API_KEY` set, or make the same read-only request in your application:

```php
require __DIR__ . '/vendor/autoload.php';

$client = new Pereval\Client((string) getenv('PEREVAL_API_KEY'));
$caps = $client->capabilities->get();
if (($caps['mode'] ?? null) !== 'sandbox') {
    throw new RuntimeException('Expected a sandbox key');
}
echo $caps['protocol_version'];
```

Check the expected mode explicitly before writes. Use separate credentials, storage and event cursors for sandbox and live. The constructor also accepts an HTTPS origin, webhook secret, commerce key, optional transport, logger and middleware, in that order.

## Integrate one member

Ask for consent before synchronizing an account. Build the profile from the member's choices, including the actual consent timestamp and text version. See the [member schema](https://pereval.dating/en/docs/). Never infer consent from a site registration.

```php
$member = $client->members->upsert($localId, $profile);
$page = $client->feed->list($localId, ['limit' => 10]);
foreach ($page['items'] as $candidate) {
    // Keep the peer's network_id separate from your own external member IDs.
    $peerId = $candidate['network_id'];
}
```

Use `members->remove($localId, 'left_network')` when consent is withdrawn. Use `account_deleted` for account deletion.

## Services

Methods return associative arrays with the API field names, including pagination fields. HTTP 204 and successful health checks return an empty array. Photo downloads return `bytes` and `content_type`. Serve them only to the authorized viewer with private, no-store caching. Treat SVG as untrusted content and never inline it. MCP returns the JSON-RPC result.

| Service | Methods |
| --- | --- |
| [capabilities](src/Capabilities.php) | get |
| [health](src/Health.php) | live, ready |
| [languages](src/Languages.php) | list |
| [members](src/Members.php) | upsert, upsertBatch, touchBatch, deactivate, restore, reinstate, touch, remove |
| [feed](src/Feed.php) | list |
| [likes](src/Likes.php) | create, withdraw, undoDislike, dislike, dislikeBatch, list |
| [matches](src/Matches.php) | list, end, clearHistory |
| [messages](src/Messages.php) | send, list, markRead |
| [events](src/Events.php) | list |
| [moderation](src/Moderation.php) | block, report |
| [photos](src/Photos.php) | createCheck, getCheck, browse |
| [commerce](src/Commerce.php) | catalog, balance, quote, order, grants, incognito, setIncognito, boost, setDelivery |
| [webhooks](src/Webhooks.php) | verify, parse |
| [mcp](src/Mcp.php) | call |

## HTTP clients, middleware and logging

All integrations are optional. Only install the packages you use. The last three
arguments of the client are a [Transport](src/Transport.php), a [Logger](src/Logger.php)
and a list of [Middleware](src/Middleware.php) instances. Defaults are cURL, no
logging and an empty list. The same client configuration applies to all services.

### Guzzle 7 and other PSR-18 clients

Run `composer require guzzlehttp/guzzle:^7.5`. Keep your existing Guzzle
HandlerStack, including any native middleware. The adapter accepts a PSR-18
client and PSR-17 request and stream factories.

```php
$factory = new GuzzleHttp\Psr7\HttpFactory();
$http = new GuzzleHttp\Client(['connect_timeout' => 5, 'timeout' => 20]);
$transport = new Pereval\Psr18Transport($http, $factory, $factory);
$client = new Pereval\Client($key, $origin, '', '', $transport);
```

Configure timeouts, TLS verification and redirect handling on third-party clients.
Use a client that returns redirects and 4xx/5xx responses to the SDK. Do not forward
partner headers to another origin. PSR-18 clients may buffer the body before the SDK reads it.

### Symfony HttpClient

Run `composer require symfony/http-client`. Pass an existing Symfony client or
decorator directly. This adapter disables redirects and buffering and sets a
20-second maximum duration per request.

```php
$http = Symfony\Component\HttpClient\HttpClient::create();
$transport = new Pereval\SymfonyTransport($http);
$client = new Pereval\Client($key, $origin, '', '', $transport);
```

### Custom extensions and PSR-3 logging

Implement Transport::send to accept a method, full URL, list of header lines
and nullable raw body. Return [HTTP status, content type, raw bytes], including
for non-2xx responses. Throw on transport failure. Preserve TLS checks and
disable redirects. Your own transport needs no PHP packages or cURL.

Implement Logger::log or use Psr3Logger with any PSR-3 logger such as Monolog.
Implement Middleware::wrap to decorate a transport, or adapt a function directly.
The first registered layer is outermost. Native client middleware runs inside it.

```php
$logger = new Pereval\Psr3Logger($applicationLogger);
$trace = new Pereval\CallableMiddleware(static function (
    Pereval\Transport $next, string $method, string $url, array $headers, ?string $body
): array {
    $headers[] = 'X-Request-ID: ' . bin2hex(random_bytes(16));
    return $next->send($method, $url, $headers, $body);
});
$client = new Pereval\Client($key, $origin, '', '', $transport, $logger, [$trace]);
```

The SDK emits one log record per transport call chain with method, HTTP status
(null on transport failure) and duration in milliseconds. Logging is synchronous.
Logger exceptions cannot change the result. Use a buffered logger for slow sinks.
Only trusted middleware should handle raw requests. Third-party debug logging
can expose headers and member data independently of SDK logging.
See [custom implementations](https://github.com/pereval-dating/pereval-php/blob/main/tests/extensions.php) and [adapter tests](https://github.com/pereval-dating/pereval-php/blob/main/tests/integrations.php).

## Delivery and retries

- [Messaging](examples/messaging.php) sends a greeting after a mutual like. Store references before sending. A client message ID must be unique per sender across matches.
- [Webhooks](examples/webhook.php) verifies the original request body. Store each event once by ID before acknowledging delivery. Map the returned status to your framework's HTTP response.
- [Polling](examples/polling.php) works with cron. Load the last saved cursor (initially 0), pass your event and cursor storage callbacks, and prevent overlapping runs. If storage fails, throw and replay the page. Deduplicate by event ID across both delivery channels.

The default cURL transport makes one request per call, disables redirects and sets a 5-second connect timeout and a 20-second request timeout. Responses are limited to 15 MiB. Catch `Pereval\ApiException` for HTTP errors (`getCode()` is the status, `error` and `detail` hold API fields), `Pereval\RpcException` for RPC failures and `JsonException` for malformed JSON. Custom clients can throw their own exceptions. cURL failures throw `RuntimeException`. Retry writes only with appropriate idempotency guarantees. Never log keys, raw request bodies or personal data.

## Development

From a source checkout run `php tests/run.php` for offline coverage of all
39 operations. Use `composer install` and `composer test:integrations` to
include Guzzle, Symfony HttpClient and Monolog.

MIT licensed. See [LICENSE](LICENSE).


## API 1.3.0

Check the platform’s integration settings with `$client->integration->get()` and the viewer’s
directional chat capabilities with `$client->matches->capabilities($match, $viewer)` before enabling attachment controls.
Use `$client->messages->sendPhoto($match, $input)` to send a chat photo, or the corresponding voice and video-note methods.
Reuse the sender’s `client_message_id` on retries. Message requests accept `reply_to`, and
history includes reaction and attachment metadata.

Profile video HEAD and GET are anonymous. For example, `$client->media->headVideo($asset)` reads asset headers.
Voice and video downloads accept an optional HTTP byte range. The public MCP demo call
`$client->mcp->demo("tools/list")` never sends the partner key.

Download protected profile photos from your backend using the authorized viewer’s external
ID. Derive the photo key from the lowercase hexadecimal SHA-256 digest of the exact URL
in `photos[]`. See [the published OpenAPI contract](https://pereval.dating/openapi.yaml).
