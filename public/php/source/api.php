<?php

function webhallen(Cards $cards, array $response): void {
  foreach ($response['products'] ?? [] as $item) {
    $category = $item['categoryTree'] ?? '';
    if (!str_starts_with($category, 'Datorkomponenter/Grafikkort')) {
      continue;
    }

    $onlineStock = $item['stock']['web'] ?? 0;
    if ($onlineStock <= 0 || !empty($item['isFyndware'])) {
      continue;
    }

    if (!isset($item['id'], $item['name'], $item['price']['price'])) {
      continue;
    }

    $url = 'https://www.webhallen.com/se/product/' . $item['id'];
    $cards->add('webhallen', $item['name'], $url, $item['price']['price']);
  }
}

// Primlogic and Multitech use the same catalogue and quote prices before VAT.
function distributor(Cards $cards, string $shop, array $response): void {
  $graphicsCardCategory = 333;

  foreach ($response['docs'] ?? [] as $item) {
    if (($item['Kategorinr'] ?? null) !== $graphicsCardCategory || !empty($item['Begagnad'])) {
      continue;
    }

    if (!isset($item['Realutpris'], $item['Moms'], $item['Produktnr'], $item['Produktnamn'])) {
      continue;
    }

    // Only use the delivery date when stock has run out and the supplier confirms it.
    $restock = null;
    if (($item['Antal_pa_lager'] ?? 0) <= 0) {
      $restock = $item['Leveransdatum'] ?? null;
      if (!$restock || !empty($item['Obekraftat'])) {
        continue;
      }
    }

    $price = $item['Realutpris'] * (1 + $item['Moms']);
    $url = "https://www.$shop.se/produkter/" . $item['Produktnr'];

    $cards->add($shop, $item['Produktnamn'], $url, $price, $restock);
  }
}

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

function cdon(Cards $cards, array $response): void {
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
