<?php

// Next.js splits the page data across script tags, sometimes in the middle of a record.
function nextData(Dom\HTMLDocument $page, string $key): Generator {
  $prefix = 'self.__next_f.push(';
  $stream = '';
  foreach ($page->querySelectorAll('script') as $script) {
    $text = $script->textContent;
    if (!str_starts_with($text, $prefix)) continue;

    $chunk = json_decode(substr($text, strlen($prefix), -1), true);
    if (($chunk[0] ?? null) === 1) $stream .= $chunk[1];
  }

  foreach (explode("\n", $stream) as $line) {
    if (!str_contains($line, '"' . $key . '":')) continue;
    $record = json_decode(explode(':', $line, 2)[1], true);
    if (is_array($record)) yield from nestedObjects($record, $key);
  }
}

function nestedObjects(array $data, string $key): Generator {
  foreach ($data as $field => $value) {
    if (!is_array($value)) continue;
    if ($field === $key) {
      yield $value;
    } else {
      yield from nestedObjects($value, $key);
    }
  }
}
