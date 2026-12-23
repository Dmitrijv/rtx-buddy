<?php

function netonnet(Cards $cards, Dom\HTMLDocument $page): void {
  foreach (nextData($page, 'product') as $item) {
    $path = $item['canonicalUrl'] ?? '';
    if (!str_contains($path, '/grafikkort/')) {
      continue;
    }

    $stock = $item['inventoryDetails']['internet'];
    $restock = null;

    // NetOnNet uses status 1 for online stock and spells the delivery field "incomming".
    if ($stock['status'] !== 1) {
      if (!$stock['hasIncomingStock'] || !$stock['incommingStockDeliveryDate']) {
        continue;
      }

      $restock = $stock['incommingStockDeliveryDate'];
    }

    $name = $item['headline']['nodes'][0]['value'];
    $url = 'https://www.netonnet.se' . $path;

    $cards->add('netonnet', $name, $url, $item['price']['price'], $restock);
  }
}
