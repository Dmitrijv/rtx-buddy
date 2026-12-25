<?php

const SWECLOCKERS_URL = 'https://priser.sweclockers.com/api/public/katalog/kategori?slug=grafikkort&market=se&model=rtx-5090';

function addSweclockersCards(Cards $cards, array $response): void {
  // Only include consumer shops we don't already query directly.
  $shops = ['inet', 'elgiganten', 'proshop', 'alina', 'ocnu', 'databyran', 'buyn', 'power'];
  $catalog = $response['products'] ?? [];

  // SweClockers sends both products and offers as rows with numbered columns.
  foreach ($catalog['prod'] ?? [] as $product) {
    $offers = $product[11] ?? [];
    if (!$offers) {
      continue;
    }

    $id = $product[1];
    $slug = $product[2];
    $name = $product[3];
    $brand = $product[4];
    $url = "https://priser.sweclockers.com/produkt/$id/$slug";

    if (stripos($name, $brand) === false) {
      $name = "$brand $name";
    }

    foreach ($offers as $offer) {
      // Each offer refers to the same stock, retailer and condition lists by index.
      $price = $offer[0];
      $stockIndex = $offer[3];
      $retailerIndex = $offer[4];
      $conditionIndex = $offer[5];

      $stock = $catalog['stock'][$stockIndex] ?? '';
      $condition = $catalog['cond'][$conditionIndex] ?? '';

      if ($stock !== 'i_lager' || $condition !== 'ny') {
        continue;
      }

      $shop = $catalog['ret'][$retailerIndex][3] ?? '';
      if (in_array($shop, $shops)) {
        $cards->add($shop, $name, $url, $price);
      }
    }
  }
}
