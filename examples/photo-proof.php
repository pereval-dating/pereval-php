<?php
declare(strict_types=1);

namespace Pereval\Examples;

use Pereval\Client;

// Pass the submitted photo URLs in their original order, excluding videos.
function ownerAdvice(Client $client, string $id, array $submitted): ?string
{
    $status = $client->members->status($id);
    if (empty($status['visible']) || ($status['moderation'] ?? null) !== 'ok' || !empty($status['rechecking'])) {
        return null;
    }
    $hint = $status['cover_advice'] ?? null;
    if ($hint && ($submitted[$hint['position'] - 1] ?? null) === $hint['url']) {
        return $hint['reason'];
    }
    return null;
}

function evidence(array $card): array
{
    return [
        'marked' => $card['photo_verified'],
        'source' => $card['verification_source'] ?? null,
        'coverMatched' => !empty($card['photos']) && in_array(0, $card['verified_photo_indexes'] ?? [], true),
    ];
}

// Read only. Show this draft to the operator before confirming any change.
function firstCoverRule(Client $client): array
{
    $caps = $client->capabilities->get();
    if (empty($caps['attribute_audience']) || empty($caps['photo_proof'])) {
        throw new \RuntimeException('Photo proof is unavailable');
    }
    $current = $client->audience->getPartner();
    if (($current['revision'] ?? null) !== 0 || !empty($current['needs_review']) || ($current['rules'] ?? null) !== []) {
        throw new \RuntimeException('Review existing rules before replacing them');
    }
    return [
        'revision' => $current['revision'],
        'rules' => [['mode' => 'strict', 'until' => 'match', 'photo_proof' => 'pereval_cover']],
    ];
}
