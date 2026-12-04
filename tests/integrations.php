<?php
declare(strict_types=1);

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Pereval\ApiException;
use Pereval\Client;
use Pereval\Psr18Transport;
use Pereval\Psr3Logger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/run.php';

$factory = new HttpFactory();
$history = [];
$stack = HandlerStack::create(new MockHandler([
    new Response(200, [], '{"id":"sent"}'),
    new Response(422, [], '{"error":"invalid","message":"private"}'),
    new Response(302, ['Location' => 'https://example.com/']),
    new Response(200, ['Content-Type' => 'image/png'], "png\0data"),
    new Response(200, [], str_repeat('x', 15 * 1024 * 1024 + 1)),
]));
$stack->push(Middleware::history($history));
$http = new GuzzleHttp\Client(['handler' => $stack]);
$sink = new TestHandler();
$logger = new Psr3Logger(new Logger('pereval', [$sink]));
$client = new Client('demo', 'https://example.org', '', '', new Psr18Transport($http, $factory, $factory), $logger);
$sent = $client->messages->send('private-match', ['text' => 'private-text']);
check($sent['id'] === 'sent', 'Guzzle response');
$request = $history[0]['request'];
check($request->getHeaderLine('Authorization') === 'Bearer demo', 'Guzzle auth');
check((string) $request->getBody() === '{"text":"private-text"}', 'Guzzle payload');
$e = fails(ApiException::class, fn() => $client->members->upsert('id', []));
check($e->getCode() === 422 && $e->error === 'invalid', 'PSR-18 API error');
check(fails(ApiException::class, fn() => $client->capabilities->get())->getCode() === 302, 'No redirect');
check($client->photos->browse('viewer', 'peer', 'key')['bytes'] === "png\0data", 'Binary response');
fails(RuntimeException::class, fn() => $client->capabilities->get());
check(count($history) === 5 && count($sink->getRecords()) === 5, 'One record per request');
check($sink->hasInfoRecords() && $sink->hasWarningRecords() && $sink->hasErrorRecords(), 'Monolog levels');
check(!preg_match('/private|demo/', json_encode($sink->getRecords())), 'Monolog data minimization');

$mock = new MockHttpClient(static function ($method, $url, $options) {
    check($method === 'GET' && $url === 'https://example.org/v1/members/me/feed?limit=2', 'Symfony request');
    check($options['max_redirects'] === 0, 'Symfony redirects disabled');
    return new MockResponse('{"items":[]}', ['http_code' => 200]);
});
$transport = new Pereval\SymfonyTransport($mock);
$client = new Client('demo', 'https://example.org', '', '', $transport);
check($client->feed->list('me', ['limit' => 2]) === ['items' => []], 'Symfony response');
$mock->setResponseFactory(new MockResponse("{}", ["http_code" => 422]));
check(fails(ApiException::class, fn() => $client->capabilities->get())->getCode() === 422, "Symfony error");
echo "Guzzle middleware, Symfony HttpClient and Monolog OK\n";
