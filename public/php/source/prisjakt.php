<?php

const PRISJAKT_URL = 'https://www.prisjakt.nu/s/grafikkort-5090/';

function addPrisjaktCards(Cards $cards, Dom\HTMLDocument $page): void {
  foreach (nextData($page, 'productCardData') as $card) {
    $product = $card['data']['product'] ?? null;
    $offer = $card['data']['offer'] ?? null;

    if (($product['category']['categoryName'] ?? '') !== 'Grafikkort') {
      continue;
    }

    if (($offer['stockStatus'] ?? '') !== 'in_stock' || ($offer['condition'] ?? '') !== 'new') {
      continue;
    }

    $url = 'https://www.prisjakt.nu' . $product['productLink'];
    $cards->add('prisjakt', $product['name'], $url, $offer['price']);
  }
}
