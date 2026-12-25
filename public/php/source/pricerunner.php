<?php

const PRICERUNNER_URL = 'https://www.pricerunner.se/cl/37/Grafikkort?attr_60534072=100018407&onlyInStock=true';

function addPriceRunnerCards(Cards $cards, Dom\HTMLDocument $page): void {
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
