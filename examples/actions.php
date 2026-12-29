<?php
declare(strict_types=1);

require __DIR__ . '/../autoload.php';

// Only call after a member chooses to disable sending superlikes.
function disableSending(Pereval\Client $client, string $id): void
{
    if (empty($client->capabilities->get()['pair_actions'])) {
        throw new RuntimeException('Missing reaction support');
    }
    $member = $client->actions->getMember($id);
    $member['actions']['superlikes']['send_enabled'] = false;
    $client->actions->setMember($id, $member);
}

// Read-only sandbox check. A feed request may use quota.
$origin = getenv('PEREVAL_ORIGIN');
$key = getenv('PEREVAL_API_KEY');
$id = getenv('PEREVAL_LOCAL_ID');
if (!$key || !$origin || $id === false || $id === '') {
    throw new RuntimeException('PEREVAL_ORIGIN / PEREVAL_API_KEY / PEREVAL_LOCAL_ID');
}
$client = new Pereval\Client($key, $origin);
$caps = $client->capabilities->get();
if ($caps['mode'] !== 'sandbox' || empty($caps['world_countries']) || empty($caps['pair_actions'])) {
    throw new RuntimeException('Expected sandbox, world_countries and pair_actions');
}
echo 'Settings revision ', $client->actions->getMember($id)['revision'], PHP_EOL;
$page = $client->feed->list($id, ['scope' => 'world', 'countries' => ['DE', 'FR']]);
foreach ($page['items'] as $card) {
    if (isset($card['actions'])) {
        echo json_encode($card['actions'], JSON_THROW_ON_ERROR), PHP_EOL;
    }
}
