<?php

use Dom\HTMLDocument;

function html(string $body): HTMLDocument {
  return HTMLDocument::createFromString($body, LIBXML_NOERROR, 'UTF-8');
}

function sek(string $text): float {
  // Shops use either a space or a dot between thousands and a comma before öre.
  $text = str_replace(["\u{a0}", ' ', '.'], '', trim($text));

  return (float) str_replace(',', '.', $text);
}
