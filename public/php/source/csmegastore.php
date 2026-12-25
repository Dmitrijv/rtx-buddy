<?php

const CSMEGASTORE_URL = 'https://csmegastore.se/l/5444/alla-grafikkort?sq=rtx%205090&csstock=1';
const CSMEGASTORE_PAGE_2_URL = CSMEGASTORE_URL . '&page=2';

function addCsMegastoreCards(Cards $cards, Dom\HTMLDocument $page): void {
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
