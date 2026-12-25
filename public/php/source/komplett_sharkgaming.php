<?php

const KOMPLETT_URL = 'https://www.komplett.se/search?q=5090';
const SHARKGAMING_URL = 'https://sharkgaming.se/datorkomponenter/grafikkort';

// Komplett and Shark Gaming embed the catalogue as JSON-LD, with different wrappers.
function addCatalogCards(Cards $cards, string $shop, Dom\HTMLDocument $page): void {
  foreach ($page->querySelectorAll('script[type="application/ld+json"]') as $script) {
    $data = json_decode($script->textContent, true);
    $catalog = $data['mainEntity'] ?? $data;

    foreach ($catalog['itemListElement'] ?? [] as $entry) {
      $product = $entry['item'] ?? $entry;
      $offer = $product['offers'] ?? null;

      if (!str_ends_with($offer['availability'] ?? '', '/InStock')) {
        continue;
      }

      if ($offer['priceCurrency'] !== 'SEK') {
        continue;
      }

      // Komplett also returns PCs with the card installed.
      if ($shop === 'komplett' && !str_contains($offer['url'], '/grafikkort/')) {
        continue;
      }

      $cards->add($shop, $product['name'], $offer['url'], $offer['price']);
    }
  }
}
