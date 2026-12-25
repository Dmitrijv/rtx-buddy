<?php

const COMPLIQ_URL = 'https://shop.compliq.se/search/ps_90?ffd=l-c-100095_36132&kw=rtx+5090';

function addCompliqCards(Cards $cards, Dom\HTMLDocument $page): void {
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
