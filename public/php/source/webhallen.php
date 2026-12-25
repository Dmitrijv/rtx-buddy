<?php

const WEBHALLEN_URL = 'https://www.webhallen.com/api/productdiscovery/search/rtx%205090';

function addWebhallenCards(Cards $cards, array $response): void {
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
