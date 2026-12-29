<?php
declare(strict_types=1);

use Pereval\ApiException;
use Pereval\Client;

// Called from run.php with a fresh recorder.
$t = new Recorder();
$c = new Client('demo', 'https://example.org/', 'secret', 'order-key', $t);
$filters = ['scope' => 'world', 'countries' => ['DE', 'FR'], 'intent' => ''];
$t->response = [200, 'application/json', '{"items":[{"actions":{"like":{"enabled":false},"superlike":{"enabled":true,"message_visibility":"after_match"}},"intents":["casual"]}]}'];
$card = $c->feed->list('a', $filters, 'page1')['items'][0];
check($card['intents'] === ['casual'] && !$card['actions']['like']['enabled'] && $card['actions']['superlike']['enabled'], 'Badges and pair actions');
check(strpos($t->url, '?scope=world&countries=DE%2CFR') !== false && in_array('X-Feed-Request-Ref: page1', $t->headers, true), 'Country query');
$c->attributes->feed('a', $filters);
check($t->body === ['scope' => 'world', 'countries' => ['DE', 'FR']], 'Country array');
$settings = ['likes' => ['enabled' => false], 'superlikes' => ['send_enabled' => false, 'message_visibility' => 'after_match']];
$c->integration->update($settings);
check($t->body === $settings, 'Patch false');
$policy = ['revision' => 0, 'confirm' => true, 'rules' => [['mode' => 'strict', 'until' => 'match', 'same_country' => false]]];
$c->audience->setPartner($policy);
check($t->body === $policy, 'Audience false');
$c->actions->setMember('a', ['network_id' => 'n', 'revision' => 0, 'actions' => []]);
check($t->raw === '{"network_id":"n","revision":0,"actions":{}}', 'Reset member overrides');
$before = $t->count;
foreach ([[$c->feed, 'list'], [$c->attributes, 'feed']] as $feed) {
    $error = fails(InvalidArgumentException::class, fn() => $feed('a', ['intent' => 'casual']));
    check(strpos($error->getMessage(), 'conditions') !== false, 'Guide to conditions');
}
fails(InvalidArgumentException::class, fn() => $c->feed->list('a', ['countries' => []]));
foreach (['', ' x', str_repeat('x', 129)] as $ref) {
    fails(InvalidArgumentException::class, fn() => $c->commerce->resolveSuperlike($ref));
}
fails(InvalidArgumentException::class, fn() => $c->commerce->sendSuperlike(['super' => false], 'sl-1'));
$like = ['local_id' => 'a', 'network_id' => 'n', 'super' => true, 'message' => 'hi', 'require_message_visibility' => 'after_match'];
$plain = new Client('demo', 'https://example.org/', 'secret', '', $t);
fails(LogicException::class, fn() => $plain->commerce->sendSuperlike($like, 'sl-1'));
check($t->count === $before, 'Invalid input blocked locally');
$t->response = [200, 'application/json', '{"matched":false}'];
$c->likes->create($like);
check($t->body === $like, 'Visibility on ordinary endpoint');
$c->commerce->sendSuperlike($like, 'sl-1');
check($t->body === $like && in_array('X-Action-Ref: sl-1', $t->headers, true), 'Paid superlike');
$t->response = [200, 'application/json', '{"status":"applied","matched":true,"match_id":"38be9161-d39a-462f-bf11-816fede56114"}'];
$receipt = $c->commerce->resolveSuperlike('sl-1');
check($receipt['matched'] && $t->raw === '{}' && in_array('X-Action-Ref: sl-1', $t->headers, true), 'Paid receipt');
foreach (['{}', '{"matched":0}', '{"matched":true}', '{"matched":false,"match_id":null}', '{"matched":true,"match_id":"bad"}'] as $body) {
    $t->response = [200, 'application/json', $body];
    fails(UnexpectedValueException::class, fn() => $c->commerce->sendSuperlike($like, 'sl-1'));
}
foreach (['{}', '{"status":"other"}', '{"status":"applied","matched":true}', '{"status":"cancelled","matched":false}'] as $body) {
    $t->response = [200, 'application/json', $body];
    fails(UnexpectedValueException::class, fn() => $c->commerce->resolveSuperlike('sl-1'));
}
$t->response = [202, 'application/json', '{"status":"cancelled"}'];
fails(UnexpectedValueException::class, fn() => $c->commerce->resolveSuperlike('sl-1'));
$t->response = [422, 'application/json', '{"error":"action_unavailable","subject":"target"}'];
$before = $t->count;
$e = fails(ApiException::class, fn() => $c->commerce->sendSuperlike($like, 'sl-1'));
check($e->error === 'action_unavailable' && $e->getCode() === 422 && $e->subject === 'target' && $t->count === $before + 1, 'No fallback');
echo "Geography, actions and paid superlikes OK\n";
