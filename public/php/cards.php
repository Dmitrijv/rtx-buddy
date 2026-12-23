<?php

require_once __DIR__ . '/lib/multi_curl.php';
require_once __DIR__ . '/shops.php';

header('Access-Control-Allow-Origin: http://dmitrijv.se');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: X-Requested-With');
header('Content-Type: application/json');

ini_set('display_errors', '0');
header('Cache-Control: no-store');

// Share one refresh across tabs and visitors, including requests that arrive at the same time.
$cacheFile = sys_get_temp_dir() . '/rtx-buddy-' . md5(__DIR__) . '.json';
$cache = fopen($cacheFile, 'c+');
$locked = $cache && flock($cache, LOCK_EX);
$snapshot = $locked ? json_decode(stream_get_contents($cache), true) : null;
$now = time();

if (!$snapshot || $now - $snapshot['updated'] >= 30) {
  $urls = shopUrls();
  $pages = getPages($urls);
  if (!$pages) {
    http_response_code(502);
    exit('[]');
  }

  $snapshot = [
    'updated' => $now,
    'unavailable' => array_keys(array_diff_key($urls, $pages)),
    'cards' => parseCards($pages),
  ];
  if ($locked) {
    rewind($cache);
    ftruncate($cache, 0);
    fwrite($cache, json_encode($snapshot, JSON_INVALID_UTF8_SUBSTITUTE));
  }
}

header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $snapshot['updated']) . ' GMT');
if ($snapshot['unavailable']) {
  header('X-Unavailable-Shops: ' . implode(', ', $snapshot['unavailable']));
}
echo json_encode($snapshot['cards'], JSON_INVALID_UTF8_SUBSTITUTE);
