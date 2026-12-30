<?php
declare(strict_types=1);

use Pereval\ApiException;
use Pereval\Client;

$t = new Recorder();
$c = new Client('demo', 'https://example.org', 'secret', 'order-key', $t);
$header = 'X-Profile-Video-Playback: ';
$calls = [
    fn($v) => $c->feed->list('me', ['limit' => 1], 'ref', $v),
    fn($v) => $c->attributes->feed('me', ['limit' => 1], 'ref', $v),
    fn($v) => $c->likes->list('me', 1, $v),
    fn($v) => $c->likes->page('me', ['limit' => 1], $v),
    fn($v) => $c->likes->incoming('me', 'peer', $v),
];
foreach ($calls as $i => $request) {
    foreach ([true, false, null] as $supported) {
        $request($supported);
        $got = array_values(array_filter($t->headers, fn($line) => strpos($line, $header) === 0));
        check($got === ($supported === null ? [] : [$header . ($supported ? 'true' : 'false')]), 'Video header');
        check(in_array('X-Feed-Request-Ref: ref', $t->headers, true) === ($i < 2), 'Stable feed reference');
        check(parse_url($t->url, PHP_URL_QUERY) === (in_array($i, [0, 2, 3], true) ? 'limit=1' : null), 'Header stays out of query');
        check($t->body === ($i === 1 ? ['limit' => 1] : null), 'Header stays out of body');
        $c->members->status('me');
        check(strpos(implode(',', $t->headers), $header) === false, 'No sticky video header');
    }
    $before = $t->count;
    foreach (['false', 0, []] as $bad) {
        fails(InvalidArgumentException::class, fn() => $request($bad));
    }
    check($t->count === $before, 'Invalid playback rejected locally');
}
$input = ['revision' => 1, 'confirm' => true, 'rules' => [
    ['mode' => 'strict', 'until' => 'match', 'photo_proof' => 'pereval'],
    ['mode' => 'strict', 'until' => 'match', 'photo_proof' => 'pereval_cover'],
]];
$remove = ['network_id' => 'id', 'revision' => 2, 'confirm' => true, 'rules' => []];
foreach ([[$input, fn($v) => $c->audience->setPartner($v)], [$remove, fn($v) => $c->audience->setMember('me', $v)]] as [$form, $send]) {
    $t->response = [422, 'application/json', '{"error":"invalid"}'];
    $before = $t->count;
    $e = fails(ApiException::class, fn() => $send($form));
    check($e->getCode() === 422 && $t->count === $before + 1 && $t->body === $form, 'No automatic confirmation or retry');
    $t->response = null;
    $form['confirm_photo_proof'] = true;
    $send($form);
    check($t->body === $form, 'Explicit photo proof confirmation');
}
$t->response = [200, 'application/json', '{"photo_proof":true}'];
check($c->capabilities->get()['photo_proof'] === true, 'Proof capability');
$t->response = [200, 'application/json', '{"items":[{"photo_verified":true,"verification_source":"partner","verified_by":"partner"},{"photo_verified":true,"verification_source":"pereval","verified_photo_indexes":[1]},{"photo_verified":false,"verified_photo_indexes":[0]},{"photo_verified":true}]}'];
$profiles = $c->feed->list('me')['items'];
check($profiles[0]['verification_source'] === 'partner' && $profiles[0]['verified_by'] === 'partner', 'Partner mark');
check($profiles[1]['verification_source'] === 'pereval' && $profiles[1]['verified_photo_indexes'] === [1], 'Pereval mark');
check(!$profiles[2]['photo_verified'] && $profiles[2]['verified_photo_indexes'] === [0], 'Partial check');
check(!isset($profiles[3]['verification_source']), 'Unknown source stays unknown');
foreach (['cover_no_face', 'cover_multiple_faces', 'cover_too_small', 'cover_invalid'] as $reason) {
    $advice = ['reason' => $reason, 'position' => 2, 'url' => 'https://example.org/2.jpg'];
    $status = ['moderation' => 'ok', 'visible' => true, 'cover_advice' => $advice];
    $t->response = [200, 'application/json', json_encode($status, JSON_THROW_ON_ERROR)];
    check($c->members->status('me') === $status, 'Advice does not change moderation');
    $event = ['id' => 'evt', 'type' => 'member.rejected', 'created_at' => '2026-12-30T00:00:00Z',
        'data' => ['member' => 'me', 'reason' => $reason, 'photo' => $advice['url']]];
    $raw = json_encode($event, JSON_THROW_ON_ERROR);
    $signature = 'sha256=' . hash_hmac('sha256', $raw, 'secret');
    check($c->webhooks->parse($raw, $signature) === $event, 'Cover rejection event');
}
$status = ['visible' => false, 'moderation' => 'rejected', 'reason' => 'contact_info'];
foreach ([null, 'broken', [], ['reason' => 'unknown'] + $advice, ['position' => 0] + $advice, ['position' => true] + $advice, ['url' => ''] + $advice] as $bad) {
    $t->response = [200, 'application/json', json_encode($status + ['cover_advice' => $bad], JSON_THROW_ON_ERROR)];
    check($c->members->status('me') === $status, 'Keep moderation when advice is invalid');
}
$t->response = [404, 'application/json', '{"error":"not_found"}'];
fails(ApiException::class, fn() => $c->members->status('me'));
$t->response = [200, 'application/json', '{'];
fails(JsonException::class, fn() => $c->members->status('me'));

echo "Photo proof, cover advice and playback headers OK\n";
