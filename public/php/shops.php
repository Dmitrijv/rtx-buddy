<?php

require_once __DIR__ . '/lib/cards.php';
require_once __DIR__ . '/lib/next.php';
require_once __DIR__ . '/source/api.php';
require_once __DIR__ . '/source/comparisons.php';
require_once __DIR__ . '/source/html.php';
require_once __DIR__ . '/source/netonnet.php';

function shopUrls(): array {
  $filter = rawurlencode('{"A00247":["NVIDIA GeForce RTX 5090"]}');
  $csMegastore = 'https://csmegastore.se/l/5444/alla-grafikkort?sq=rtx%205090&csstock=1';

  return [
    'webhallen' => 'https://www.webhallen.com/api/productdiscovery/search/rtx%205090',
    'primlogic' => 'https://api.primlogic.se/products?search=rtx%205090&limit=100',
    'multitech' => 'https://api.multitech.se/products?search=rtx%205090&limit=100',
    'cdon' => 'https://search-bff.cdon.se/search/v2/result',
    'komplett' => 'https://www.komplett.se/search?q=5090',
    'netonnet' => 'https://www.netonnet.se/search?query=RTX%205090',
    'sharkgaming' => 'https://sharkgaming.se/datorkomponenter/grafikkort',
    'compliq' => 'https://shop.compliq.se/search/ps_90?ffd=l-c-100095_36132&kw=rtx+5090',
    'compumail' => "https://compu-mail.se/sv/category/komponenter/grafikkort/nvidiagrafikkort?filters=$filter",
    'csmegastore' => $csMegastore,
    'csmegastore (page 2)' => "$csMegastore&page=2",
    'sweclockers' => 'https://priser.sweclockers.com/api/public/katalog/kategori?slug=grafikkort&market=se&model=rtx-5090',
    'prisjakt' => 'https://www.prisjakt.nu/s/grafikkort-5090/',
    'pricerunner' => 'https://www.pricerunner.se/cl/37/Grafikkort?attr_60534072=100018407&onlyInStock=true',
  ];
}

function parseCards(array $pages): array {
  $cards = new Cards();
  foreach ($pages as $shop => $body) {
    try {
      match ($shop) {
        'webhallen' => webhallen($cards, json_decode($body, true)),
        'primlogic', 'multitech' => distributor($cards, $shop, json_decode($body, true)),
        'cdon' => cdon($cards, json_decode($body, true)),
        'komplett', 'sharkgaming' => productCatalog($cards, $shop, html($body)),
        'netonnet' => netonnet($cards, html($body)),
        'compliq' => compliq($cards, html($body)),
        'compumail' => compumail($cards, html($body)),
        'csmegastore', 'csmegastore (page 2)' => csMegastore($cards, html($body)),
        'sweclockers' => sweclockers($cards, json_decode($body, true)),
        'prisjakt' => prisjakt($cards, html($body)),
        'pricerunner' => priceRunner($cards, html($body)),
      };
    } catch (Throwable $error) {
      error_log("$shop response failed: " . $error->getMessage());
    }
  }
  return $cards->sorted();
}
