<?php

// Keep warnings out of the JSON written to stdout.
ini_set('display_errors', 'stderr');

require_once __DIR__ . '/../public/php/shops.php';

$snapshot = fetchSnapshot();
if (!$snapshot) {
  fwrite(STDERR, "No shops responded. Keeping the last deployment.\n");
  exit(1);
}

echo json_encode($snapshot, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
