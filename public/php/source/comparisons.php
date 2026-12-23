<?php

function sweclockers(Cards $cards, array $response): void {
  // The compact catalogue stores names and stock labels once, indexed by each offer.
  $catalog = $response['products'] ?? [];
  foreach ($catalog['prod'] ?? [] as $product) {
    if (!isset($product[11])) continue;
    [1 => $id, 2 => $slug, 3 => $name, 4 => $brand, 11 => $offers] = $product;
    if (stripos($name, $brand) === false) $name = "$brand $name";
    $url = "https://priser.sweclockers.com/produkt/$id/$slug";

    foreach ($offers as $offer) {
      [0 => $price, 3 => $stock, 4 => $retailer, 5 => $condition] = $offer;
      if (($catalog['stock'][$stock] ?? '') !== 'i_lager') continue;
      if (($catalog['cond'][$condition] ?? '') !== 'ny') continue;

      // Only include consumer shops we don't already query directly.
      $shop = $catalog['ret'][$retailer][3] ?? '';
      if (in_array($shop, ['inet', 'elgiganten', 'proshop', 'alina', 'ocnu', 'databyran', 'buyn', 'power'])) {
        $cards->add($shop, $name, $url, $price);
      }
    }
  }
}

function prisjakt(Cards $cards, Dom\HTMLDocument $page): void {
  foreach (nextData($page, 'productCardData') as $card) {
    $product = $card['data']['product'] ?? null;
    $offer = $card['data']['offer'] ?? null;
    if (($product['category']['categoryName'] ?? '') !== 'Grafikkort') continue;
    if (($offer['stockStatus'] ?? '') !== 'in_stock' || ($offer['condition'] ?? '') !== 'new') continue;

    $url = 'https://www.prisjakt.nu' . $product['productLink'];
    $cards->add('prisjakt', $product['name'], $url, $offer['price']);
  }
}

function priceRunner(Cards $cards, Dom\HTMLDocument $page): void {
  $payload = $page->querySelector('#initial_payload')?->textContent;
  if (!$payload) return;

  $data = json_decode($payload, true);
  foreach ($data['__DEHYDRATED_QUERY_STATE__']['queries'] ?? [] as $query) {
    if (($query['queryKey'][0] ?? '') !== 'cl-list-data-query') continue;

    foreach ($query['state']['data']['pages'][0]['products'] ?? [] as $product) {
      if (($product['outOfStock'] ?? true) || ($product['condition'] ?? '') !== 'NEW') continue;
      $price = $product['lowestPrice'] ?? null;
      if (($price['currency'] ?? '') !== 'SEK') continue;

      $url = 'https://www.pricerunner.se' . $product['url'];
      $cards->add('pricerunner', $product['name'], $url, $price['amount']);
    }
  }
}
