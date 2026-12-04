<?php
declare(strict_types=1);

require __DIR__ . '/../autoload.php';

// Persist both references before the first attempt and reuse them on retries.
function likeAndGreet(
    Pereval\Client $client,
    string $localId,
    string $peerNetworkId,
    string $actionRef,
    string $messageId,
    string $text
): ?array {
    $like = $client->likes->create(['from' => $localId, 'to' => $peerNetworkId], $actionRef);
    if (!$like['matched']) {
        return null;
    }
    return $client->messages->send($like['match_id'], [
        'from' => $localId,
        'text' => $text,
        'client_message_id' => $messageId,
    ]);
}
