<?php
declare(strict_types=1);

require __DIR__ . '/../autoload.php';

// Call from the site's webhook route. Return 204 only after durable storage.
function receive(Pereval\Client $client, callable $storeOnce): int
{
    try {
        $event = $client->webhooks->parse(
            file_get_contents('php://input'),
            $_SERVER['HTTP_X_NETWORK_SIGNATURE'] ?? ''
        );
    } catch (UnexpectedValueException | JsonException $e) {
        return 400;
    }
    $storeOnce($event['id'], $event);
    return 204;
}
