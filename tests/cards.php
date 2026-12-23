<?php

require_once __DIR__ . '/../public/php/lib/cards.php';

function check(bool $passed, string $message): void {
  if (!$passed) {
    throw new RuntimeException($message);
  }
}

$cards = new Cards();
$url = 'https://shop.example/gpu';

// The same listing can appear on two pages of a shop's catalogue.
$cards->add('shop', 'RTX 5090 OC', $url, 36000);
$cards->add('shop', 'RTX 5090 OC', $url, 36000);
$cards->add('shop', 'RTX5090', "$url/2", '35999.50');

$cards->add('shop', 'RTX™ 5090', "$url/3", 30000, '2099-01-02');
$cards->add('shop', 'RTX 5090', "$url/4", 31000, '2098-12-31T23:00:00.000Z');

$excludedNames = [
  'RTX 5080',
  'RTX 5090D',
  'RTX 5090 Laptop',
  'RTX 5090 AI BOX',
  'RTX 5090 vattenblock',
];

foreach ($excludedNames as $name) {
  $cards->add('shop', $name, "$url/other", 1000);
}

$cards->add('shop', 'RTX 5090', "$url/free", 0);
$cards->add('shop', 'RTX 5090', 'javascript:alert(1)', 1000);
$cards->add('shop', 'RTX 5090', "$url/past", 1000, '2020-01-01');
$cards->add('shop', 'RTX 5090', "$url/invalid", 1000, '2099-02-31');

$offers = $cards->sorted();

check(array_column($offers, 'price') == [35999.50, 36000, 31000, 30000], 'Filter and sort offers');
check(array_column($offers, 'status') === [1, 1, 2, 2], 'Stock before restocks');
check($offers[2]['restockDate'] === '2099-01-01', 'Restock on the Swedish calendar date');
check($offers[3]['restockDays'] === $offers[2]['restockDays'] + 1, 'Days until restock');
