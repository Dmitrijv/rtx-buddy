<?php

const NETONNET_URL = 'https://www.netonnet.se/search?query=RTX%205090';

function addNetonnetCards(Cards $cards, Dom\HTMLDocument $page): void {
  foreach (nextData($page, 'product') as $item) {
    $path = $item['canonicalUrl'] ?? '';
    if (!str_contains($path, '/grafikkort/')) {
      continue;
    }

    // NetOnNet spells the delivery field "incomming".
    $stock = $item['inventoryDetails']['internet'] ?? [];
    $inStock = ($stock['status'] ?? null) === 1;
    $delivery = $stock['incommingStockDeliveryDate'] ?? null;
    $confirmedDelivery = $delivery && !empty($stock['hasIncomingStock']);

    if (!$inStock && !$confirmedDelivery) {
      continue;
    }

    $name = $item['headline']['nodes'][0]['value'];
    $url = 'https://www.netonnet.se' . $path;
    $price = $item['price']['price'];
    $restock = $inStock ? null : $delivery;

    $cards->add('netonnet', $name, $url, $price, $restock);
  }
}
