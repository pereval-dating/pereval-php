<?php
declare(strict_types=1);

use Pereval\ApiException;
use Pereval\Client;
use Pereval\RpcException;
use Pereval\Transport;

require __DIR__ . '/../autoload.php';

function check(bool $condition, string $description): void
{
    if (!$condition) {
        throw new RuntimeException($description);
    }
}

function fails(string $class, callable $operation): Throwable
{
    try {
        $operation();
    } catch (Throwable $e) {
        check($e instanceof $class, (string) $e);
        return $e;
    }
    throw new RuntimeException("Expected $class");
}

final class Recorder implements Transport
{
    public array $routes = [];
    public array $headers;
    public ?array $body;
    public string $url;
    public ?array $response = null;

    public function send(string $method, string $url, array $headers, ?string $body): array
    {
        $this->url = $url;
        $this->headers = $headers;
        $this->body = $body === null ? null : json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        $path = parse_url($url, PHP_URL_PATH);
        $this->routes["$method $path"] = true;
        $probe = in_array($path, ['/healthz', '/readyz'], true);
        check(in_array('Authorization: Bearer demo', $headers, true) === (!$probe && $path !== '/mcp/demo' && strpos($path, '/v2/media/video/') !== 0), 'Partner header');
        check(in_array('X-Commerce-Key: order-key', $headers, true) === ($path === '/v2/commerce/orders'), 'Commerce header');
        return $this->response ?? [200, 'application/json', $probe ? 'ok' : '{}'];
    }
}

$t = new Recorder();
$c = new Client('demo', 'https://example.org/', 'secret', 'order-key', $t);
$c->health->live();
$c->health->ready();
$c->capabilities->get();
$c->languages->list();
$c->members->upsert('id', ['display_name' => 'Анна']);
check($t->body === ['display_name' => 'Анна'], 'Member payload');
$c->members->upsertBatch([['external_id' => 'id']]);
check($t->body['items'][0]['external_id'] === 'id', 'Batch');
$c->members->touchBatch(['id']);
check($t->body === ['local_ids' => ['id']], 'Activity');
$c->members->touch('id');
$c->members->deactivate('id');
$c->members->restore('id');
$c->members->reinstate('id');
$c->members->remove('id', 'left_network');
$c->feed->list('id', ['verified_only' => true, 'cursor' => 'a+b', 'lat' => 0], 'page');
check(in_array('X-Feed-Request-Ref: page', $t->headers, true), 'Feed ref');
check($t->url === 'https://example.org/v2/members/id/feed?verified_only=true&cursor=a%2Bb&lat=0', 'Query');
$c->likes->create(['from' => 'me', 'to' => 'peer'], 'action');
check(in_array('X-Action-Ref: action', $t->headers, true), 'Action ref');
$c->likes->withdraw('a & b', 'id');
check(strpos($t->url, '?from=a%20%26%20b') !== false, 'Encoded sender');
$c->likes->undoDislike('me', 'id');
$c->likes->dislike('me', 'peer');
$c->likes->dislikeBatch([['from' => 'me', 'to' => 'peer']]);
$c->likes->list('id');
$c->matches->list('id');
$c->matches->end('id', 'me', false, 0);
check(strpos($t->url, 'erase=false&cooldown_days=0') !== false, 'Erase and cooldown');
$c->matches->clearHistory('id', 'me');
$c->messages->send('id', ['from' => 'me', 'text' => 'Hello']);
$c->messages->list('id', 'me');
$c->messages->markRead('id', 'me', 'last');
check($t->body === ['as' => 'me', 'up_to' => 'last'], 'Receipt');
$c->events->list(12, 10);
check(strpos($t->url, '?after=12&limit=10') !== false, 'Polling cursor');
$c->moderation->block('me', 'peer');
$c->moderation->report('me', 'peer', 'spam');
$c->photos->createCheck('ref', 'ru', 'https://example.org/done', []);
$c->photos->getCheck('id');
$c->commerce->catalog();
$c->commerce->balance();
$c->commerce->quote('me', 'boost', 1);
$c->commerce->order('quote', 'ref');
check($t->body === ['quote_id' => 'quote', 'external_order_ref' => 'ref'], 'Order');
$c->commerce->grants('id');
$c->commerce->incognito('id');
$c->commerce->setIncognito('id', false);
$c->commerce->boost('id');
$c->commerce->setDelivery('feed', true);
$t->response = [200, 'application/json', '{"jsonrpc":"2.0","id":1,"result":{"tools":[]}}'];
check($c->mcp->call('tools/list') === ['tools' => []], 'RPC result');
check($c->mcp->demo('tools/list') === ['tools' => []], 'Anonymous MCP result');
$t->response = null;
$c->integration->get();
$c->integration->update(['capabilities' => ['chat.photos.receive' => true]]);
check($t->body === ['capabilities' => ['chat.photos.receive' => true]], 'Integration settings');
$c->matches->capabilities('id', 'viewer');
$attachment = ['from' => 'viewer', 'client_message_id' => 'ref'];
$c->messages->sendPhoto('id', $attachment + ['photo_jpeg' => 'dGVzdA==', 'reply_to' => 'id']);
check($t->body['reply_to'] === 'id', 'Photo reply');
$c->messages->sendVoice('id', $attachment + ['audio' => 'dGVzdA==']);
$c->messages->sendVideoNote('id', $attachment + ['video' => 'dGVzdA==']);
$t->response = [204, '', ''];
$c->messages->setLike('id', 'id', 'viewer', false);
check($t->body === ['as' => 'viewer', 'liked' => false], 'Remove like');
$t->response = [200, 'image/jpeg', 'binary'];
$c->photos->browse('id', 'id', 'id');
$c->messages->getPhoto('id', 'id', 'viewer');
$t->response = [206, 'audio/mp4', 'audio', ['content-range' => 'bytes 2-5/10']];
check($c->messages->getVoice('id', 'id', 'viewer', 'bytes=2-5')['headers']['content-range'] === 'bytes 2-5/10', 'Voice range response');
$t->response = [200, 'video/mp4', 'video'];
$c->messages->getVideoNote('id', 'id', 'viewer');
$c->media->getVideo('id', 'bytes=2-5');
$t->response = [200, 'video/mp4', ''];
check($c->media->headVideo('id')['bytes'] === '', 'HEAD video');
$routes = array_keys($t->routes);
sort($routes);
check($routes === json_decode(file_get_contents(__DIR__ . '/routes.json'), true), 'OpenAPI coverage');
$t->response = [200, 'image/jpeg', 'binary'];
check($c->photos->browse('id', 'peer', 'a+b')['bytes'] === 'binary', 'Photo');
check($t->url === 'https://example.org/v2/members/id/photos/peer/a%2Bb', 'Photo URL');
$t->response = [200, 'text/html', 'unexpected'];
fails(UnexpectedValueException::class, fn() => $c->photos->browse('id', 'peer', 'image'));
$t->response = [200, '', '{"error":{"message":"missing","code":-32601}}'];
fails(RpcException::class, fn() => $c->mcp->call('unknown'));
$t->response = [422, '', '{"error":"invalid","message":"missing consent"}'];
$e = fails(ApiException::class, fn() => $c->members->upsert('id', []));
check($e->getCode() === 422 && $e->error === 'invalid' && $e->detail === 'missing consent', 'HTTP error');
$t->response = [302, '', ''];
fails(ApiException::class, fn() => $c->capabilities->get());
$t->response = [204, '', ''];
check($c->members->touch('id') === [], 'No content');
fails(InvalidArgumentException::class, fn() => new Client('demo', 'http://example.com'));
fails(InvalidArgumentException::class, fn() => $c->members->touch('..'));
fails(InvalidArgumentException::class, fn() => $c->feed->list('id', [], "invalid\nref"));
fails(LogicException::class, fn() => (new Client('demo'))->commerce->order('q', 'ref'));
$raw = '{"id":"ev","type":"like","created_at":"2026-11-01T12:00:00Z","data":{}}';
$sig = 'sha256=' . hash_hmac('sha256', $raw, 'secret');
check($c->webhooks->parse($raw, $sig)['id'] === 'ev', 'Signed event');
fails(UnexpectedValueException::class, fn() => $c->webhooks->parse($raw . ' ', $sig));
fails(UnexpectedValueException::class, fn() => $c->webhooks->parse('{}', 'sha256=' . hash_hmac('sha256', '{}', 'secret')));
check(!(new Client('demo'))->webhooks->verify('', ''), 'Missing secret');

require __DIR__ . '/../examples/polling.php';
require __DIR__ . '/../examples/messaging.php';
require __DIR__ . '/../examples/webhook.php';
$t->response = [200, '', '{"items":[{"id":"a"},{"id":"b"}],"next_after":8}'];
$cursor = 5;
$save = static function (int $next) use (&$cursor): void {
    $cursor = $next;
};
fails(RuntimeException::class, fn() => poll($c, 5, static function () {
    throw new RuntimeException('Storage unavailable');
}, $save));
check($cursor === 5, 'Failed page must be replayed');
$seen = [];
poll($c, 5, static function ($id, $event) use (&$seen) {
    $seen[$id] = $event;
}, $save);
check($cursor === 8 && count($seen) === 2, 'Committed page');
$t->response = [200, '', '{"matched":false}'];
check(likeAndGreet($c, 'me', 'peer', 'ref', 'greeting', 'Hi') === null, 'No message without match');
check(receive($c, static function () {
    throw new RuntimeException('Unsigned event stored');
}) === 400, 'Reject unsigned webhook');
require __DIR__ . "/extensions.php";
echo PHP_VERSION . " OK: " . count($routes) . " operations, photos, webhooks, examples and errors\n";

$t = new Recorder();
$c = new Client('demo', 'https://example.org/', 'secret', 'order-key', $t);
$c->members->patch(0, ['height_cm' => null]);
check($t->body === ['height_cm' => null] && $t->url === 'https://example.org/v2/members/0', 'Partial update');
$c->messages->markReadWithSharing('m', '001', 'msg', false);
check($t->body === ['local_id' => '001', 'up_to' => 'msg', 'share' => false], 'Private read');
$c->moderation->context('case', 'item', 'Review');
check(isset($t->routes['POST /v2/moderation/cases/case/materials/item/context']) && $t->body === ['reason' => 'Review'], 'Context');
$c->messages->remove('m', 'msg', '001');
check(isset($t->routes['DELETE /v2/matches/m/messages/msg']) && strpos($t->url, 'local_id=001') !== false, 'Remove message');
echo "Platform extensions OK\n";
