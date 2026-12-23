<?php

use Dom\HTMLDocument;

function html(string $body): HTMLDocument {
  return HTMLDocument::createFromString($body, LIBXML_NOERROR, 'UTF-8');
}

function sek(string $text): float {
  // Shops use either a space or a dot between thousands and a comma before öre.
  $text = str_replace(["\u{a0}", ' ', '.'], '', trim($text));

  return (float) str_replace(',', '.', $text);
}

function compliq(Cards $cards, HTMLDocument $page): void {
  foreach ($page->querySelectorAll('.b-product-list__item') as $row) {
    if (!$row->querySelector('.icon-in-stock')) {
      continue;
    }

    $link = $row->querySelector('a.b-product-list__item-name');
    $price = $row->querySelector('.b-price_small')?->textContent;

    if (!$link || !$price) {
      continue;
    }

    $name = $link->textContent;

    // Replace the long list of specifications with the SKU to distinguish variants.
    if (str_contains($name, 'DP/HDMI')) {
      $sku = $row->querySelector('.b-sku ._copytext')?->textContent;
      $name = explode(' GDDR7', $name)[0] . " $sku";
    }

    $url = 'https://shop.compliq.se' . $link->getAttribute('href');
    $cards->add('compliq', $name, $url, sek($price));
  }
}

function compumail(Cards $cards, HTMLDocument $page): void {
  foreach ($page->querySelectorAll('.grid-product-item') as $row) {
    if (!$row->querySelector('.stockstatus .inventory-green')) {
      continue;
    }

    $link = $row->querySelector('a.product-link');

    // The first price includes VAT.
    $price = $row->querySelector('.price[data-price]')?->getAttribute('data-price');

    if (!$link || !$price) {
      continue;
    }

    $name = $link->getAttribute('data-product-name');
    $url = 'https://compu-mail.se' . $link->getAttribute('href');

    $cards->add('compumail', $name, $url, $price);
  }
}

function csMegastore(Cards $cards, HTMLDocument $page): void {
  foreach ($page->querySelectorAll('.m-product-card') as $row) {
    if (!$row->querySelector('.stock.green')) {
      continue;
    }

    $link = $row->querySelector('a[href^="/i/"]');
    $name = $row->querySelector('.m-product-card__name')?->textContent;
    $price = $row->querySelector('.m-product-card__price-text')?->textContent;

    if (!$link || !$name || !$price) {
      continue;
    }

    $url = 'https://csmegastore.se' . $link->getAttribute('href');
    $cards->add('csmegastore', $name, $url, sek($price));
  }
}

// Komplett and Shark Gaming embed the catalogue as JSON-LD, with different wrappers.
function productCatalog(Cards $cards, string $shop, HTMLDocument $page): void {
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
