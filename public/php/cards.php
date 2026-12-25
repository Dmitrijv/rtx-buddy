<?php

require_once __DIR__ . '/shops.php';

const CACHE_SECONDS = 30;

// A warning from a single shop would break the JSON response.
ini_set('display_errors', '0');

header('Access-Control-Allow-Origin: http://dmitrijv.se');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: X-Requested-With');
header('Content-Type: application/json');
header('Cache-Control: no-store');

$snapshot = cachedSnapshot();
if (!$snapshot) {
  http_response_code(502);
  exit('[]');
}

header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $snapshot['updated']) . ' GMT');

if ($snapshot['unavailable']) {
  header('X-Unavailable-Shops: ' . implode(', ', $snapshot['unavailable']));
}

echo json_encode($snapshot['cards'], JSON_INVALID_UTF8_SUBSTITUTE);

function cachedSnapshot(): ?array {
  $cacheFile = sys_get_temp_dir() . '/rtx-buddy-' . md5(__DIR__) . '.json';
  $cache = fopen($cacheFile, 'c+');

  // Hold the lock until we return so simultaneous visitors share one refresh.
  if (!$cache || !flock($cache, LOCK_EX)) {
    return fetchSnapshot();
  }

  $snapshot = json_decode(stream_get_contents($cache), true);
  if ($snapshot && time() - $snapshot['updated'] < CACHE_SECONDS) {
    return $snapshot;
  }

  $snapshot = fetchSnapshot();
  if ($snapshot) {
    rewind($cache);
    ftruncate($cache, 0);
    fwrite($cache, json_encode($snapshot, JSON_INVALID_UTF8_SUBSTITUTE));
  }

  return $snapshot;
}
