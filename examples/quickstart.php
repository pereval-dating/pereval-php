<?php
declare(strict_types=1);

require __DIR__ . '/../autoload.php';

$key = getenv('PEREVAL_API_KEY');
if (!$key) {
    exit("Set PEREVAL_API_KEY to your sandbox key.\n");
}
$client = new Pereval\Client($key);
$caps = $client->capabilities->get();
if (($caps['mode'] ?? null) !== 'sandbox') {
    throw new RuntimeException('Expected sandbox mode');
}
echo "Sandbox protocol " . $caps['protocol_version'] . PHP_EOL;
