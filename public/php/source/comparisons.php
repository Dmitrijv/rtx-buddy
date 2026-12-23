<?php

function sweclockers(Cards $cards, array $response): void {
  // Only include consumer shops we don't already query directly.
  $shops = ['inet', 'elgiganten', 'proshop', 'alina', 'ocnu', 'databyran', 'buyn', 'power'];
  $catalog = $response['products'] ?? [];

  // SweClockers sends both products and offers as rows with numbered columns.
  foreach ($catalog['prod'] ?? [] as $product) {
    $offers = $product[11] ?? [];
    if (!$offers) {
      continue;
    }

    $id = $product[1];
    $slug = $product[2];
    $name = $product[3];
    $brand = $product[4];
    $url = "https://priser.sweclockers.com/produkt/$id/$slug";

    if (stripos($name, $brand) === false) {
      $name = "$brand $name";
    }

    foreach ($offers as $offer) {
      // Each offer refers to the same stock, retailer and condition lists by index.
      $price = $offer[0];
      $stockIndex = $offer[3];
      $retailerIndex = $offer[4];
      $conditionIndex = $offer[5];

      $stock = $catalog['stock'][$stockIndex] ?? '';
      $condition = $catalog['cond'][$conditionIndex] ?? '';

      if ($stock !== 'i_lager' || $condition !== 'ny') {
        continue;
      }

      $shop = $catalog['ret'][$retailerIndex][3] ?? '';
      if (in_array($shop, $shops)) {
        $cards->add($shop, $name, $url, $price);
      }
    }
  }
}

function prisjakt(Cards $cards, Dom\HTMLDocument $page): void {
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

function priceRunner(Cards $cards, Dom\HTMLDocument $page): void {
  $payload = $page->querySelector('#initial_payload')?->textContent;
  if (!$payload) {
    return;
  }

  $data = json_decode($payload, true);
  $queries = $data['__DEHYDRATED_QUERY_STATE__']['queries'] ?? [];

  // The page embeds several query results. Only the category listing carries these offers.
  foreach ($queries as $query) {
    if (($query['queryKey'][0] ?? '') !== 'cl-list-data-query') {
      continue;
    }

    $products = $query['state']['data']['pages'][0]['products'] ?? [];

    foreach ($products as $product) {
      if (($product['outOfStock'] ?? true) || ($product['condition'] ?? '') !== 'NEW') {
        continue;
      }

      $price = $product['lowestPrice'] ?? null;
      if (($price['currency'] ?? '') !== 'SEK') {
        continue;
      }

      $url = 'https://www.pricerunner.se' . $product['url'];
      $cards->add('pricerunner', $product['name'], $url, $price['amount']);
    }
  }
}
