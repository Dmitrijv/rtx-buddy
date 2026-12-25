<?php

require_once __DIR__ . '/lib/cards.php';
require_once __DIR__ . '/lib/html.php';
require_once __DIR__ . '/lib/multi_curl.php';
require_once __DIR__ . '/lib/next.php';

require_once __DIR__ . '/source/webhallen.php';
require_once __DIR__ . '/source/primlogic_multitech.php';
require_once __DIR__ . '/source/cdon.php';
require_once __DIR__ . '/source/komplett_sharkgaming.php';
require_once __DIR__ . '/source/netonnet.php';
require_once __DIR__ . '/source/compliq.php';
require_once __DIR__ . '/source/compumail.php';
require_once __DIR__ . '/source/csmegastore.php';
require_once __DIR__ . '/source/sweclockers.php';
require_once __DIR__ . '/source/prisjakt.php';
require_once __DIR__ . '/source/pricerunner.php';

function fetchSnapshot(): ?array {
  $updated = time();
  $urls = shopUrls();
  $pages = getPages($urls);

  if (!$pages) {
    return null;
  }

  // A shop that returned an empty catalogue is still reachable.
  return [
    'updated' => $updated,
    'unavailable' => array_keys(array_diff_key($urls, $pages)),
    'cards' => parseCards($pages),
  ];
}

// getPages() keeps these names as keys so parseCards() can identify each response.
function shopUrls(): array {
  return [
    // Shop APIs
    'webhallen' => WEBHALLEN_URL,
    'primlogic' => PRIMLOGIC_URL,
    'multitech' => MULTITECH_URL,
    'cdon' => CDON_URL,

    // Shop pages
    'komplett' => KOMPLETT_URL,
    'netonnet' => NETONNET_URL,
    'sharkgaming' => SHARKGAMING_URL,
    'compliq' => COMPLIQ_URL,
    'compumail' => compumailUrl(),
    'csmegastore' => CSMEGASTORE_URL,
    'csmegastore (page 2)' => CSMEGASTORE_PAGE_2_URL,

    // Price comparison sites
    'sweclockers' => SWECLOCKERS_URL,
    'prisjakt' => PRISJAKT_URL,
    'pricerunner' => PRICERUNNER_URL,
  ];
}

function parseCards(array $pages): array {
  $cards = new Cards();

  foreach ($pages as $shop => $body) {
    try {
      match ($shop) {
        'webhallen' => addWebhallenCards($cards, json_decode($body, true)),
        'primlogic', 'multitech' => addDistributorCards($cards, $shop, json_decode($body, true)),
        'cdon' => addCdonCards($cards, json_decode($body, true)),

        'komplett', 'sharkgaming' => addCatalogCards($cards, $shop, html($body)),
        'netonnet' => addNetonnetCards($cards, html($body)),
        'compliq' => addCompliqCards($cards, html($body)),
        'compumail' => addCompumailCards($cards, html($body)),
        'csmegastore', 'csmegastore (page 2)' => addCsMegastoreCards($cards, html($body)),

        'sweclockers' => addSweclockersCards($cards, json_decode($body, true)),
        'prisjakt' => addPrisjaktCards($cards, html($body)),
        'pricerunner' => addPriceRunnerCards($cards, html($body)),
      };
    } catch (Throwable $error) {
      // One shop changing its response format shouldn't hide the other offers.
      error_log("$shop response failed: " . $error->getMessage());
    }
  }

  return $cards->sorted();
}
