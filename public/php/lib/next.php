<?php

function nextData(Dom\HTMLDocument $page, string $key): Generator {
  $stream = nextDataStream($page);

  // Each record starts with an ID, for example af:{"product":{...}}.
  $field = '"' . $key . '":';

  foreach (explode("\n", $stream) as $line) {
    if (!str_contains($line, $field)) {
      continue;
    }

    [, $json] = explode(':', $line, 2);
    $record = json_decode($json, true);

    if (is_array($record)) {
      yield from nestedObjects($record, $key);
    }
  }
}

function nextDataStream(Dom\HTMLDocument $page): string {
  $prefix = 'self.__next_f.push(';
  $stream = '';

  // Next.js can split a record across several <script> tags. Join the text chunks first.
  foreach ($page->querySelectorAll('script') as $script) {
    $text = $script->textContent;
    if (!str_starts_with($text, $prefix)) {
      continue;
    }

    // self.__next_f.push([1, "..."]) carries a piece of the text stream.
    $json = substr($text, strlen($prefix), -1);
    $chunk = json_decode($json, true);

    if (($chunk[0] ?? null) === 1) {
      $stream .= $chunk[1];
    }
  }

  return $stream;
}

function nestedObjects(array $data, string $key): Generator {
  foreach ($data as $field => $value) {
    if (!is_array($value)) {
      continue;
    }

    if ($field === $key) {
      yield $value;
    } else {
      yield from nestedObjects($value, $key);
    }
  }
}
