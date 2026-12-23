<?php

function getPages(array $requests): array {
  $multi = curl_multi_init();

  foreach ($requests as $request) {
    curl_setopt_array($request, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_CONNECTTIMEOUT => 3,
      CURLOPT_TIMEOUT => 8,
      CURLOPT_FAILONERROR => true,
      CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
    ]);
    if (PHP_OS_FAMILY === 'Windows') {
      curl_setopt($request, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
    curl_multi_add_handle($multi, $request);
  }

  do {
    $result = curl_multi_exec($multi, $running);
    if ($running) curl_multi_select($multi);
  } while ($running && $result === CURLM_OK);

  $pages = [];
  foreach ($requests as $shop => $request) {
    $body = curl_multi_getcontent($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    if ($status === 200 && $body && !curl_errno($request)) {
      $pages[$shop] = $body;
    } else {
      error_log("$shop request failed ($status) " . curl_error($request));
    }
    curl_multi_remove_handle($multi, $request);
  }
  return $pages;
}
