<?php

function netonnet(Cards $cards, Dom\HTMLDocument $page): void {
  foreach (nextData($page, 'product') as $item) {
    $path = $item['canonicalUrl'] ?? '';
    if (!str_contains($path, '/grafikkort/')) continue;

    $stock = $item['inventoryDetails']['internet'];
    $restock = null;
    if ($stock['status'] !== 1) {
      if (!$stock['hasIncomingStock'] || !$stock['incommingStockDeliveryDate']) continue;
      $restock = $stock['incommingStockDeliveryDate'];
    }

    $name = $item['headline']['nodes'][0]['value'];
    $cards->add('netonnet', $name, 'https://www.netonnet.se' . $path, $item['price']['price'], $restock);
  }
}
