<?php
require __DIR__ . '/../autoload.php';

$origin = getenv('PEREVAL_ORIGIN');
$key = getenv('PEREVAL_API_KEY');
$id = getenv('PEREVAL_LOCAL_ID');
if (!$origin || !$key || $id === false || $id === '') {
    throw new RuntimeException('PEREVAL_ORIGIN / PEREVAL_API_KEY / PEREVAL_LOCAL_ID');
}
$client = new Pereval\Client($key, $origin);
$caps = $client->capabilities->get();
if ($caps['mode'] !== 'sandbox' || empty($caps['profile_attributes'])) {
    throw new RuntimeException('sandbox / profile_attributes');
}
$catalog = $client->attributes->getCatalog();
$page = $client->attributes->feed($id, ['locale' => 'en']);
echo $catalog['revision'], ' ', count($page['items']), PHP_EOL;
