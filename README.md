# Pereval PHP SDK

[![Version](https://img.shields.io/packagist/v/pereval-dating/pereval-php)](https://packagist.org/packages/pereval-dating/pereval-php)
[![Tests](https://github.com/pereval-dating/pereval-php/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/pereval-dating/pereval-php/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](https://github.com/pereval-dating/pereval-php/blob/main/LICENSE)
[API documentation](https://pereval.dating/en/docs/) · [API reference](https://pereval.dating/en/docs/reference/)

Integrate a dating site with the [Pereval partner API](https://pereval.dating/en/docs/).

The SDK covers **92 of 93 HTTP operations** in the [API specification](https://pereval.dating/openapi.yaml), including the optional commerce pilot. Use a standard MCP client for the separate [interactive playground](https://pereval.dating/en/docs/agent-kit/#mcp-playground). Check capabilities with your sandbox key before enabling optional features.

## Separate MCP credentials in SDK 2.6.0

[Issue an MCP key](https://pereval.dating/en/docs/agent-kit/#mcp-setup) for the
selected TEST or LIVE connection. Give the agent only `PEREVAL_MCP_KEY`.
Use `Client::forMcp()` to call `/mcp` without a REST key. The public demo
sends neither credential.

When upgrading from 2.5.0, keep `PEREVAL_API_KEY` and your webhook secret in the REST application.
If an agent previously had this key, rotate it in the application and revoke
the old key. The SDK fails locally if the required key is missing and never
retries a rejected MCP call with a REST key.

```php
$client = \Pereval\Client::forMcp((string) getenv('PEREVAL_MCP_KEY'));
$tools = $client->mcp->call('tools/list');
```

Check `tools/list` for this connection. The default LIVE tools are
`capabilities` and `list_languages`. Diagnostics, aggregate analytics and
platform settings require additional grants. Member data, actions, events and commerce
are available over MCP only in TEST. Keep actual user operations in the
application's REST client. Before a test write, call the `capabilities` tool
and require `structuredContent.mode` to equal `sandbox`. Stop on any error,
including `isError: true` in a successful HTTP response.

## Install

Requires PHP 7.4 or 8.x with JSON. The default transport requires cURL. Use a [supported PHP release](https://www.php.net/supported-versions.php) in production. Older versions are compatibility targets only. No framework, background daemon or third-party PHP library is required.

```sh
composer require pereval-dating/pereval-php:2.6.0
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
| [integration](src/Integration.php) | get, update |
| [media](src/Media.php) | getVideo, headVideo |
| [health](src/Health.php) | live, ready |
| [languages](src/Languages.php) | list |
| [attributes](src/Attributes.php) | definitions, catalogs, getCatalog, setCatalog, getMappings, setMappings, preview, getAnswers, setAnswers, feed |
| [actions](src/Actions.php) | getMember, setMember |
| [audience](src/Audience.php) | getPartner, setPartner, getMember, setMember |
| [exchange](src/Exchange.php) | get, set |
| [reactions](src/Reactions.php) | submit, receipt |
| [members](src/Members.php) | upsert, upsertBatch, touchBatch, deactivate, restore, reinstate, touch, remove, patch, summaries, status, counters, removeWithOptions |
| [feed](src/Feed.php) | list |
| [likes](src/Likes.php) | create, withdraw, undoDislike, dislike, dislikeBatch, list, incoming, page, withdrawWithOptions, undoDislikeWithOptions, dislikePartial |
| [matches](src/Matches.php) | list, end, clearHistory, capabilities, get, page |
| [messages](src/Messages.php) | send, list, markRead, sendPhoto, sendVoice, sendVideoNote, getPhoto, getVoice, getVideoNote, setLike, remove, markReadWithSharing, page |
| [events](src/Events.php) | list |
| [moderation](src/Moderation.php) | block, report, blocks, unblock, member, memberAction, cases, evidence, material, context, act, reportItem |
| [photos](src/Photos.php) | createCheck, getCheck, browse, dispute |
| [commerce](src/Commerce.php) | sendSuperlike, resolveSuperlike, catalog, balance, quote, order, grants, incognito, setIncognito, boost, setDelivery |
| [mcp](src/Mcp.php) | call, demo |
| [webhooks](src/Webhooks.php) | verify, parse |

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
92 operations. Use `composer install` and `composer test:integrations` to
include Guzzle, Symfony HttpClient and Monolog.

MIT licensed. See [LICENSE](LICENSE).


## Photo checks and playback in API 2.5.0

A profile mark and a selfie match on an individual photo can differ. `photo_verified` is the overall mark. `verification_source` identifies an accepted platform claim (`partner`) or a network check (`pereval`). If `verification_source` is absent, leave the source unknown. Older responses could set `verified_by` to `partner` even for a network check. `verified_photo_indexes` counts **visible photos from zero**. A partial check can match photo 0 even when the profile has no overall mark.

The owner's status may include `cover_advice`. Show it only on a visible profile with moderation `ok` and no recheck in progress. Match its URL and **one-based position in submitted photos** first. Videos do not count in either numbering system. A missing or malformed suggestion says nothing about moderation. Keep using `visible` and `moderation` for their respective decisions. A separate `member.rejected` webhook can carry `cover_no_face`, `cover_multiple_faces`, `cover_too_small` or `cover_invalid`. Check current status before acting on an older event. A photos-only PATCH preserves existing videos. A full PUT must include them to keep them.

For audience rules, check both `attribute_audience` and `photo_proof` in capabilities. Select one criterion per rule.

| Criterion | Requirement |
| --- | --- |
| `verified_photo: true` | An accepted overall mark from either source |
| `photo_proof: "pereval"` | A Pereval mark and at least one visible photo matched by Pereval |
| `photo_proof: "pereval_cover"` | A selfie match on the first visible photo, even if the overall check is incomplete |

Use two separate rules to require both Pereval checks. The [example](examples/photo-proof.php) prepares a first rule without saving it. After the operator reviews the impact and approves the draft, submit the complete rule set.

```php
// $draft is the reviewed result of Pereval\Examples\firstCoverRule($client).
$client->audience->setPartner([
    'confirm' => true,
    'confirm_photo_proof' => true,
] + $draft);
```

The SDK never adds either confirmation. If the previous **or** new rules contain `photo_proof`, explicitly send `confirm_photo_proof: true` even when removing the last proof rule. The same applies to a member's rules, which also require `network_id`. Keep the current revision and any required mapping token. On 409, fetch the rules again and request a new review. On 422, inspect the error before changing the request.

The last optional argument `profileVideoPlayback` declares whether the receiving client can play profile videos. Pass `true` or `false` per request. Omit it for unknown support. The SDK sends `X-Profile-Video-Playback` only on the ordinary feed, attribute feed, likes list and single incoming like. This supports aggregate comparisons. It grants no upload rights and records no human view.

```php
$client->feed->list('me', ['limit' => 5], null, true);
$client->attributes->feed('me', ['locale' => 'en'], null, false);
$client->likes->list('me', 10, true);
$client->likes->page('me', ['limit' => 10], false);
$client->likes->incoming('me', $peerId, true);
```

## API 2.4.0 features

See the [example](examples/actions.php) for a country search and per-member reaction settings. Check the capabilities of the partner key on every serving replica before enabling new options. Older servers can ignore new fields.

- With `world_countries`, use `scope=world` and `countries` (for example, DE and FR) on either feed. Start with a new cursor when changing or clearing the search. With `audience_geography`, a rule can check the visitor's `countries`, the owner's `member_countries`, or `same_country` (false requires different known countries). Combine separate rules to restrict both sides.
- The legacy feed filter `intent` has been removed. A nonempty value fails locally. Use `conditions` on the attribute feed for search. Profile `intents` remain display badges.
- With `pair_actions`, configure platform defaults via integration updates. Within `likes` and `superlikes`, `enabled` controls receiving and `send_enabled` controls sending. Read `actions->getMember` and replace overrides with `actions->setMember` using the returned network ID and revision. An empty actions object resets overrides. Re-read after a conflict.
- Check `actions.like.enabled` and `actions.superlike.enabled` independently on fresh profiles. Availability does not imply a sufficient balance. Before attaching a note, inspect `message_visibility`. For guaranteed timing send `require_message_visibility` with `before_match` or `after_match`. On 422 `action_unavailable`, refresh the card. Never silently weaken the requirement or change the reaction.

### Server-side paid superlikes

With `commerce_superlikes` and a spending key, use `commerce->sendSuperlike` with `super: true` and a durable, unique action reference. Reuse it only for the identical request. Never fall back to ordinary likes. For an uncertain result, stop sending and call `commerce->resolveSuperlike` with that reference. This finalizes the operation. An absent send becomes permanently cancelled and late delivery is blocked. Settle the reservation once on `applied`, even when `matched` is false. Release it only on confirmed `cancelled`. If resolution fails or the response is invalid, keep the reservation and retry resolution with the same reference. Never resolve a legacy like.

## API 2.3.0 features

Try the [attribute feed example](examples/attributes.php) with a sandbox API origin in `PEREVAL_ORIGIN`, a test key in `PEREVAL_API_KEY` and an existing local member ID in `PEREVAL_LOCAL_ID`. It prints the catalog revision and number of profiles. Requesting a feed may use the sandbox quota.

The base `protocol_version` remains `2.0.0`. Check capabilities per key. A platform without extra fields can keep using the ordinary feed.

- With `gender_preferences`, include `updated_at` when changing `preferred_genders`. Omitting the list on an update preserves the existing choice.
- With `profile_attributes`, publish a catalog before submitting answers. Use `attribute_mappings` for explicitly reviewed conversions and `attribute_search` for search conditions. A display label alone never establishes a match.
- With `attribute_audience`, partner and member restrictions both apply. Conditions on unknown values must use `unknown: "exclude"`. Disable liking for cards with `can_like: false`. Never retry by silently dropping a restriction.
- With `partner_exchange`, both sides must allow exchange. Review the impact before confirming closures. Process `like.withdrawn` and `match.closed` even if your local cache still shows the pair.
- For replacement writes, fetch the revision, edit the complete set and send it back. On HTTP 409, re-read and resolve the conflict. On 503 `not_ready`, wait before retrying. Keep the same `operation_id` for retries of one reaction and retrieve its receipt after a timeout.

Pass associative arrays for JSON objects and indexed arrays for lists.

| Client method | HTTP operation |
| --- | --- |
| `attributes->definitions()` | `GET /v2/integration/attribute-definitions` |
| `attributes->catalogs($partnerId)` | `GET /v2/integration/attribute-catalogs` |
| `attributes->getCatalog()` | `GET /v2/integration/attributes` |
| `attributes->setCatalog($input)` | `PUT /v2/integration/attributes` |
| `attributes->getMappings()` | `GET /v2/integration/attribute-mappings` |
| `attributes->setMappings($input)` | `PUT /v2/integration/attribute-mappings` |
| `attributes->preview($input)` | `POST /v2/integration/attribute-mappings/preview` |
| `attributes->getAnswers($localId)` | `GET /v2/members/{local_id}/attributes` |
| `attributes->setAnswers($localId, $input)` | `PUT /v2/members/{local_id}/attributes` |
| `attributes->feed($localId, $input, $requestRef)` | `POST /v2/members/{local_id}/attribute-feed` |
| `audience->getPartner()` | `GET /v2/integration/audience` |
| `audience->setPartner($input)` | `PUT /v2/integration/audience` |
| `audience->getMember($localId)` | `GET /v2/members/{local_id}/audience` |
| `audience->setMember($localId, $input)` | `PUT /v2/members/{local_id}/audience` |
| `exchange->get()` | `GET /v2/integration/exchange` |
| `exchange->set($input)` | `PUT /v2/integration/exchange` |
| `reactions->submit($input)` | `POST /v2/reaction-operations` |
| `reactions->receipt($id)` | `GET /v2/reaction-operations/{id}` |
| `members->summaries($filters)` | `GET /v2/members` |
| `members->status($localId)` | `GET /v2/members/{local_id}/status` |
| `members->counters($localId)` | `GET /v2/members/{local_id}/counters` |
| `likes->incoming($localId, $networkId)` | `GET /v2/members/{local_id}/likes/{network_id}` |
| `matches->get($matchId, $localId)` | `GET /v2/matches/{match_id}` |
| `photos->dispute($id)` | `POST /v2/photo-checks/{id}/dispute` |

Use `likes->page`, `matches->page` and `messages->page` with query parameters to keep the full response, including pagination cursors. Use `members->removeWithOptions` for guarded member removal, `likes->withdrawWithOptions` and `likes->undoDislikeWithOptions` for `include=profile`, `likes->dislikePartial` for per-item results and `photos->browse` for image sizes.

### Guarded deletion and return

Use `members->removeWithOptions` with `reason`, `network_id` and `requested_at`. Keep those values stable across retries. The SDK maps the HTTP 204 headers to `ignored: true` if a guard failed, or `deletion_id` if deletion succeeded. Custom transports must preserve response headers. Save the deletion ID. It can also be available on a `member_deleted` error as `ApiException::$deletionId`.

Only send `recreate: true` with that ID after the member has explicitly chosen to register again. A successful upsert with `resume_required: true` still leaves the profile hidden. Check each batch item separately. Use the returned `photo_paths` only for the authorized viewer.

## API 2.0.0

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
