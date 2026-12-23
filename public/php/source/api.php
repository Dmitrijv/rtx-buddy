<?php

function webhallen(Cards $cards, array $response): void {
  foreach ($response['products'] ?? [] as $item) {
    if (!str_starts_with($item['categoryTree'] ?? '', 'Datorkomponenter/Grafikkort')) continue;
    if (($item['stock']['web'] ?? 0) <= 0 || !empty($item['isFyndware'])) continue;
    if (!isset($item['id'], $item['name'], $item['price']['price'])) continue;

    $url = 'https://www.webhallen.com/se/product/' . $item['id'];
    $cards->add('webhallen', $item['name'], $url, $item['price']['price']);
  }
}

// Primlogic and Multitech use the same catalogue and quote prices before VAT.
function distributor(Cards $cards, string $shop, array $response): void {
  foreach ($response['docs'] ?? [] as $item) {
    if (($item['Kategorinr'] ?? null) !== 333 || !empty($item['Begagnad'])) continue;
    if (!isset($item['Realutpris'], $item['Moms'], $item['Produktnr'], $item['Produktnamn'])) continue;

    $restock = null;
    if (($item['Antal_pa_lager'] ?? 0) <= 0) {
      if (empty($item['Leveransdatum']) || !empty($item['Obekraftat'])) continue;
      $restock = $item['Leveransdatum'];
    }

    $price = $item['Realutpris'] * (1 + $item['Moms']);
    $url = "https://www.$shop.se/produkter/" . $item['Produktnr'];
    $cards->add($shop, $item['Produktnamn'], $url, $price, $restock);
  }
}

function cdonSearch(): CurlHandle {
  $request = curl_init('https://search-bff.cdon.se/search/v2/result');
  curl_setopt($request, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'market: SE', 'locale: sv-SE']);
  curl_setopt($request, CURLOPT_POSTFIELDS, json_encode([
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
  ]));
  return $request;
}

function cdon(Cards $cards, array $response): void {
  foreach ($response['articles'] ?? [] as $item) {
    if (($item['stock'] ?? 0) <= 0 || ($item['price']['currency'] ?? '') !== 'SEK') continue;
    if (!isset($item['articleUrl'], $item['title'], $item['price']['amount'])) continue;

    $url = 'https://cdon.se' . $item['articleUrl'];
    $cards->add('cdon', $item['title'], $url, $item['price']['amount']);
  }
}
