<?php
declare(strict_types=1);

use Pereval\CallableMiddleware;
use Pereval\Client;
use Pereval\Logger;
use Pereval\Middleware;
use Pereval\Transport;

$logger = new class implements Logger {
    public array $records = [];
    public bool $fail = false;

    public function log(string $level, string $message, array $context): void
    {
        $this->records[] = [$level, $message, $context];
        if ($this->fail) {
            throw new RuntimeException('Broken log sink');
        }
    }
};

$outer = new class implements Middleware {
    public function wrap(Transport $next): Transport
    {
        return (new CallableMiddleware(static function ($transport, $method, $url, $headers, $body) {
            $headers[] = 'X-Outer: first';
            return $transport->send($method, $url, $headers, $body);
        }))->wrap($next);
    }
};
$inner = new CallableMiddleware(static function ($next, $method, $url, $headers, $body) {
    check(end($headers) === 'X-Outer: first', 'Middleware order');
    $headers[] = 'X-Inner: second';
    return $next->send($method, $url, $headers, $body);
});
$recorder = new Recorder();
$client = new Client('demo', 'https://example.org', '', 'order-key', $recorder, $logger, [$outer, $inner]);
$recorder->response = [200, '', '{"items":[{"bio":"private"}]}'];
$client->feed->list('private-member', ['city' => 'private-city']);
check(end($recorder->headers) === 'X-Inner: second', 'Custom transport received middleware headers');
$recorder->response = [422, '', '{"error":"invalid","message":"private-detail"}'];
fails(Pereval\ApiException::class, fn() => $client->messages->send('private-match', ['text' => 'private-text']));
$logger->fail = true;
$recorder->response = [201, '', '{"id":"private-order"}'];
check($client->commerce->order('q', 'private-ref')['id'] === 'private-order', 'Logging is best effort');
$broken = new CallableMiddleware(static function () {
    throw new RuntimeException('private-error');
});
$other = new Client('demo', 'https://example.org', '', '', $recorder, $logger, [$broken]);
$ex = fails(RuntimeException::class, fn() => $other->capabilities->get());
check($ex->getMessage() === 'private-error', 'Preserve original exception');
check(array_column($logger->records, 0) === ['info', 'warning', 'info', 'error'], 'Log levels');
foreach ($logger->records as [, $message, $context]) {
    check($message === 'Pereval HTTP request', 'Fixed log message');
    check(array_keys($context) === ['method', 'status', 'duration_ms'], 'Only safe fields logged');
}
check(!preg_match('/private|demo|order-key|example.org/', json_encode($logger->records)), 'No payload or keys');
fails(InvalidArgumentException::class, fn() => new Client('demo', 'https://example.org', '', '', null, null, [null]));
if (!extension_loaded('curl')) {
    fails(LogicException::class, fn() => (new Client('demo'))->capabilities->get());
}
