<?php

function getPages(array $urls): array {
  // Start curl.exe first so it runs alongside PHP cURL. PHP handles any job that couldn't start.
  $jobs = startWindowsRequests($urls);
  $remainingUrls = array_diff_key($urls, $jobs);

  $pages = fetchWithPhpCurl($remainingUrls);
  $windowsPages = finishWindowsRequests($jobs);

  return $pages + $windowsPages;
}

function startWindowsRequests(array $urls): array {
  $curl = getenv('SystemRoot') . '\System32\curl.exe';
  if (PHP_OS_FAMILY !== 'Windows' || !is_file($curl) || !function_exists('proc_open')) {
    return [];
  }

  // These shops can return HTTP 403 to Windows PHP while accepting curl.exe.
  $shops = ['cdon', 'compumail', 'csmegastore', 'csmegastore (page 2)'];
  $jobs = [];

  foreach ($shops as $shop) {
    if (!isset($urls[$shop])) {
      continue;
    }

    $args = [$curl, '-q', '--silent', '--fail', '--compressed', '--max-time', '8', $urls[$shop]];

    if ($shop === 'cdon') {
      array_push($args, '-H', 'market: SE', '-H', 'locale: sv-SE', '--json', cdonSearch());
    }

    // A large page could fill a pipe and block curl while PHP waits for the other shops.
    $output = tmpfile();
    if (!$output) {
      continue;
    }

    $process = proc_open($args, [1 => $output], $pipes);
    if ($process) {
      $jobs[$shop] = [$process, $output];
    }
  }

  return $jobs;
}

function fetchWithPhpCurl(array $urls): array {
  $multi = curl_multi_init();
  $requests = [];

  foreach ($urls as $shop => $url) {
    $request = curl_init($url);

    curl_setopt_array($request, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_ENCODING => '',
      CURLOPT_CONNECTTIMEOUT => 3,
      CURLOPT_TIMEOUT => 8,
      CURLOPT_FAILONERROR => true,
      CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
        . '(KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36',
    ]);

    if (PHP_OS_FAMILY === 'Windows') {
      curl_setopt($request, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }

    if ($shop === 'cdon') {
      curl_setopt($request, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'market: SE',
        'locale: sv-SE',
      ]);
      curl_setopt($request, CURLOPT_POSTFIELDS, cdonSearch());
    }

    curl_multi_add_handle($multi, $request);
    $requests[$shop] = $request;
  }

  // Advance all requests together, sleeping until a socket is ready for more work.
  do {
    $result = curl_multi_exec($multi, $running);
    if ($running) {
      curl_multi_select($multi);
    }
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

function finishWindowsRequests(array $jobs): array {
  $pages = [];

  foreach ($jobs as $shop => [$process, $output]) {
    $exitCode = proc_close($process);

    if ($exitCode === 0) {
      rewind($output);
      $pages[$shop] = stream_get_contents($output);
    } else {
      error_log("$shop request failed (curl exit $exitCode)");
    }

    fclose($output);
  }

  return $pages;
}
