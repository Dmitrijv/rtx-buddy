<?php

final class Cards {
  private const IN_STOCK = 1;
  private const INCOMING = 2;

  private array $offers = [];

  // Parsers omit the restock date for in-stock offers.
  public function add(
    string $source,
    string $name,
    string $url,
    mixed $price,
    ?string $restock = null
  ): void {
    $name = trim(preg_replace('/\s+/u', ' ', $name));

    if (!$this->isDesktopRtx5090($name)) {
      return;
    }

    if (!str_starts_with($url, 'https://') || !filter_var($url, FILTER_VALIDATE_URL)) {
      return;
    }

    if (!is_numeric($price) || $price <= 0) {
      return;
    }

    $status = self::IN_STOCK;
    $restockDate = '';
    $restockDays = '';

    if ($restock !== null) {
      $zone = new DateTimeZone('Europe/Stockholm');
      $today = new DateTimeImmutable('today', $zone);
      $date = $this->parseRestockDate($restock, $zone);

      if (!$date || $date <= $today) {
        return;
      }

      $status = self::INCOMING;
      $restockDate = $date->format('Y-m-d');
      $restockDays = $today->diff($date)->days;
    }

    // Shops can share a SweClockers URL. Only deduplicate within the same shop.
    $this->offers["$source $url"] = [
      'source' => $source,
      'name' => $name,
      'url' => $url,
      'price' => round($price, 2),
      'status' => $status,
      'restockDate' => $restockDate,
      'restockDays' => $restockDays,
    ];
  }

  private function isDesktopRtx5090(string $name): bool {
    if (!preg_match('/\bRTX[ ™-]*5090\b/iu', $name)) {
      return false;
    }

    // Search results also include laptops and accessories with the GPU in the title.
    $excluded = '/\b(AI BOX|XG Mobile|laptop|vattenblock|GPU[- ]block|backplate|riser|kabel)\b/i';

    return !preg_match($excluded, $name);
  }

  private function parseRestockDate(string $restock, DateTimeZone $zone): ?DateTimeImmutable {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $restock)) {
      return null;
    }

    try {
      $date = new DateTimeImmutable($restock, $zone);
    } catch (DateMalformedStringException) {
      return null;
    }

    // PHP accepts dates like February 31 and rolls them into March with a warning.
    if (DateTimeImmutable::getLastErrors()) {
      return null;
    }

    // Midnight in Stockholm can arrive as the previous evening in UTC.
    return $date->setTimezone($zone)->setTime(0, 0);
  }

  public function sorted(): array {
    $cards = array_values($this->offers);

    // PHP compares the fields from left to right. In-stock cards tie on date, so price comes next.
    usort($cards, static fn($a, $b) =>
      [$a['status'], $a['restockDate'], $a['price'], $a['name']] <=>
      [$b['status'], $b['restockDate'], $b['price'], $b['name']]
    );

    return $cards;
  }
}
