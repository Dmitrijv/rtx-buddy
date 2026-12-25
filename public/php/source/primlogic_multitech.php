<?php

const PRIMLOGIC_URL = 'https://api.primlogic.se/products?search=rtx%205090&limit=100';
const MULTITECH_URL = 'https://api.multitech.se/products?search=rtx%205090&limit=100';

// Primlogic and Multitech use the same catalogue and quote prices before VAT.
function addDistributorCards(Cards $cards, string $shop, array $response): void {
  $graphicsCardCategory = 333;

  foreach ($response['docs'] ?? [] as $item) {
    if (($item['Kategorinr'] ?? null) !== $graphicsCardCategory || !empty($item['Begagnad'])) {
      continue;
    }

    if (!isset($item['Realutpris'], $item['Moms'], $item['Produktnr'], $item['Produktnamn'])) {
      continue;
    }

    $inStock = ($item['Antal_pa_lager'] ?? 0) > 0;
    $delivery = $item['Leveransdatum'] ?? null;
    $confirmedDelivery = $delivery && empty($item['Obekraftat']);

    if (!$inStock && !$confirmedDelivery) {
      continue;
    }

    $name = $item['Produktnamn'];
    $url = "https://www.$shop.se/produkter/" . $item['Produktnr'];
    $price = $item['Realutpris'] * (1 + $item['Moms']);
    $restock = $inStock ? null : $delivery;

    $cards->add($shop, $name, $url, $price, $restock);
  }
}
