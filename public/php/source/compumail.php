<?php

function compumailUrl(): string {
  $filter = rawurlencode('{"A00247":["NVIDIA GeForce RTX 5090"]}');

  return "https://compu-mail.se/sv/category/komponenter/grafikkort/nvidiagrafikkort?filters=$filter";
}

function addCompumailCards(Cards $cards, Dom\HTMLDocument $page): void {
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
