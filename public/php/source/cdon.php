<?php

const CDON_URL = 'https://search-bff.cdon.se/search/v2/result';

// CDON takes the search and category filter in a JSON POST body.
function cdonSearch(): string {
  return json_encode([
    'searchPhrase' => 'RTX 5090',
    'userId' => 'rtx-buddy',
    'personalizationEnabled' => false,
    'offset' => 0,
    'pageSize' => 96,
    'sort' => 'relevance',
    'filters' => [[
      'key' => 'categories',
      'type' => 'terms',
      'values' => ['Hemelektronik > Datorer > Datorkomponenter > Grafikkort'],
    ]],
  ]);
}

function addCdonCards(Cards $cards, array $response): void {
  foreach ($response['articles'] ?? [] as $item) {
    $price = $item['price'] ?? null;
    if (($item['stock'] ?? 0) <= 0 || ($price['currency'] ?? '') !== 'SEK') {
      continue;
    }

    if (!isset($item['articleUrl'], $item['title'], $price['amount'])) {
      continue;
    }

    $url = 'https://cdon.se' . $item['articleUrl'];
    $cards->add('cdon', $item['title'], $url, $price['amount']);
  }
}
