<?php

require_once __DIR__ . '/lib/multi_curl.php';
require_once __DIR__ . '/shops.php';

header('Access-Control-Allow-Origin: http://dmitrijv.se');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: X-Requested-With');
header('Content-Type: application/json');

ini_set('display_errors', '0');
$pages = getPages(shopRequests());
if (!$pages) http_response_code(502);

echo json_encode(parseCards($pages), JSON_INVALID_UTF8_SUBSTITUTE);
