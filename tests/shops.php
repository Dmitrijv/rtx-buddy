<?php

require_once __DIR__ . '/../public/php/shops.php';
require_once __DIR__ . '/cards.php';

// The same card is incoming at Primlogic and already in stock at Multitech.
$primlogic = [
  'Kategorinr' => 333,
  'Produktnr' => 19917,
  'Produktnamn' => 'ASUS RTX 5090',
  'Realutpris' => 32000,
  'Moms' => 0.25,
  'Begagnad' => false,
  'Antal_pa_lager' => 0,
  'Leveransdatum' => '2098-12-31T23:00:00Z',
  'Obekraftat' => false,
];
$multitech = array_replace($primlogic, ['Antal_pa_lager' => 2]);

$pages = [
  'primlogic' => json_encode(['docs' => [$primlogic]]),
  'multitech' => json_encode(['docs' => [$multitech]]),

  'webhallen' => '{"products": [
    {
      "name": "PC RTX 5090",
      "categoryTree": "Stationär dator",
      "stock": {"web": 2}
    },
    {
      "name": "RTX 5090",
      "categoryTree": "Datorkomponenter/Grafikkort GPU",
      "stock": {"web": 0}
    },
    {
      "name": "MSI RTX 5090",
      "categoryTree": "Datorkomponenter/Grafikkort GPU",
      "stock": {"web": 1},
      "isFyndware": false,
      "id": 123,
      "price": {"price": "39990.00"}
    }
  ]}',

  'cdon' => '{"articles": [{
    "title": "RTX 5090",
    "stock": 2,
    "price": {"amount": 35000, "currency": "SEK"},
    "articleUrl": "/produkt/card"
  }]}',

  'compliq' => '<div class="b-product-list__item">
    <a class="b-product-list__item-name" href="/gpu">RTX 5090</a>
    <i class="icon-in-stock"></i>
    <div class="b-price_small">39&nbsp;843,75 inkl. moms</div>
  </div>',

  'compumail' => '<div class="grid-product-item">
    <a class="product-link" href="/sv/p/123" data-product-name="RTX 5090"></a>
    <span class="price" data-price="39000"></span>
    <span class="price" data-price="31200"></span>
    <span class="stockstatus"><i class="inventory-green"></i></span>
  </div>',

  'csmegastore' => '<div class="m-product-card">
    <a href="/i/123"><h3 class="m-product-card__name">RTX 5090</h3></a>
    <span class="m-product-card__price-text">41.999,00</span>
    <span class="stock green"></span>
  </div>',
];

$offers = parseCards($pages);

check(array_column($offers, 'price', 'source') == [
  'cdon' => 35000,
  'compumail' => 39000,
  'compliq' => 39843.75,
  'webhallen' => 39990,
  'multitech' => 40000,
  'csmegastore' => 41999,
  'primlogic' => 40000,
], 'Shop prices include VAT');

check(end($offers)['restockDate'] === '2099-01-01', 'Expected deliveries follow available cards');

// Page two can repeat an offer from page one before listing the remaining cards.
$firstPage = $pages['csmegastore'];
$secondPage = $firstPage . str_replace('/i/123', '/i/456', $firstPage);

$offers = parseCards([
  'csmegastore' => $firstPage,
  'csmegastore (page 2)' => $secondPage,
]);

check(array_column($offers, 'url') === [
  'https://csmegastore.se/i/123',
  'https://csmegastore.se/i/456',
], 'Merge both CS Megastore pages without duplicates');

// Komplett lists both the card and a complete PC with the same card name.
$product = [
  'name' => 'RTX 5090 OC',
  'offers' => [
    'url' => 'https://www.komplett.se/product/1/grafikkort/card',
    'price' => '38990',
    'priceCurrency' => 'SEK',
    'availability' => 'https://schema.org/InStock',
  ],
];

$pc = $product;
$pc['offers']['url'] = 'https://www.komplett.se/product/2/gamingdator/pc';

$list = ['itemListElement' => [['item' => $product], ['item' => $pc]]];
$komplett = '<script type="application/ld+json">' . json_encode($list) . '</script>';
$offers = parseCards(['komplett' => $komplett]);

check(array_column($offers, 'price') == [38990], 'Only standalone cards from Komplett');

// Cover the other JSON-LD format, with mainEntity and no item wrapper.
$product['offers']['url'] = 'https://sharkgaming.se/gpu';
$catalog = ['mainEntity' => ['itemListElement' => [$product]]];
$sharkgaming = '<script type="application/ld+json">' . json_encode($catalog) . '</script>';
$offers = parseCards(['sharkgaming' => $sharkgaming]);

check(array_column($offers, 'price', 'source') == ['sharkgaming' => 38990], 'Shark Gaming catalogue');

// SweClockers columns 3, 4 and 5 point into the stock, retailer and condition lists below.
$shopOffers = [
  [30000, null, 0, 0, 0, 0],
  [31000, null, 0, 1, 0, 1],
  [32000, null, 0, 1, 0, 0],
  [33000, null, 0, 1, 1, 0],
];

$catalog = [
  'ret' => [['id', 'Inet', 'SE', 'inet'], ['id', 'Proshop', 'DK', 'proshop']],
  'stock' => ['slut', 'i_lager'],
  'cond' => ['ny', 'begagnad'],
  'prod' => [
    ['id', 123, 'gpu', 'RTX 5090', 'MSI', null, null, null, null, null, 0, $shopOffers],
  ],
];

$offers = parseCards(['sweclockers' => json_encode(['products' => $catalog])]);

check(
  array_column($offers, 'price', 'source') == ['inet' => 32000, 'proshop' => 33000],
  'Keep new stock from different shops sharing one comparison URL'
);

// Split a single record across scripts the way Next.js does on NetOnNet and Prisjakt.
function nextPage(array $data): string {
  $record = 'af:' . json_encode($data);
  $html = '';

  foreach (str_split($record, 75) as $chunk) {
    $html .= '<script>self.__next_f.push(' . json_encode([1, $chunk]) . ')</script>';
  }

  return $html;
}

$netonnet = [
  'canonicalUrl' => '/grafikkort/gpu',
  'inventoryDetails' => ['internet' => ['status' => 1]],
  'headline' => ['nodes' => [['value' => 'RTX 5090']]],
  'price' => ['price' => 34000],
];

$incoming = $netonnet;
$incoming['inventoryDetails']['internet'] = [
  'status' => 2,
  'hasIncomingStock' => true,
  'incommingStockDeliveryDate' => '2099-01-02',
];
$unconfirmed = array_replace($primlogic, ['Obekraftat' => true]);

$offers = parseCards([
  'netonnet' => nextPage(['product' => $incoming]),
  'primlogic' => json_encode(['docs' => [$unconfirmed]]),
]);

check(array_column($offers, 'restockDate', 'source') === [
  'netonnet' => '2099-01-02',
], 'Only show confirmed deliveries');

$prisjakt = [
  'product' => [
    'category' => ['categoryName' => 'Grafikkort'],
    'name' => 'RTX 5090',
    'productLink' => '/gpu',
  ],
  'offer' => [
    'stockStatus' => 'in_stock',
    'condition' => 'new',
    'price' => 32000,
  ],
];

$new = [
  'name' => 'RTX 5090',
  'url' => '/gpu',
  'outOfStock' => false,
  'condition' => 'NEW',
  'lowestPrice' => ['currency' => 'SEK', 'amount' => 33000],
];
$used = array_replace($new, ['condition' => 'USED', 'url' => '/used']);

$query = ['queryKey' => ['cl-list-data-query']];
$query['state']['data']['pages'][] = ['products' => [$new, $used]];
$priceRunner = json_encode(['__DEHYDRATED_QUERY_STATE__' => ['queries' => [$query]]]);

$offers = parseCards([
  'netonnet' => nextPage(['product' => $netonnet]),
  'prisjakt' => nextPage(['productCardData' => ['data' => $prisjakt]]),
  'pricerunner' => '<script id="initial_payload">' . $priceRunner . '</script>',
  'komplett' => '<html>Unavailable</html>',
]);

check(
  array_column($offers, 'source') === ['prisjakt', 'pricerunner', 'netonnet'],
  'Read split Next.js records and exclude used offers even when another catalogue is missing'
);

check(array_column($offers, 'price') == [32000, 33000, 34000], 'Comparison prices in SEK');
