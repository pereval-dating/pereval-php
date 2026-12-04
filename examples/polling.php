<?php
declare(strict_types=1);

require __DIR__ . '/../autoload.php';

// Run one worker per partner from cron. Persist each event by ID before returning.
function poll(Pereval\Client $client, int $after, callable $store, callable $saveCursor): void
{
    $page = $client->events->list($after, 100);
    foreach ($page['items'] as $event) {
        $store($event['id'], $event);
    }
    $saveCursor($page['next_after']);
}
