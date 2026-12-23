<?php

final class Cards {
  private array $offers = [];

  public function add(string $source, string $name, string $url, $price, ?string $restock = null): void {
    $name = trim(preg_replace('/\s+/u', ' ', $name));
    if (!preg_match('/\bRTX[ ™-]*5090\b/iu', $name)) return;
    if (preg_match('/\b(AI BOX|XG Mobile|laptop|vattenblock|GPU[- ]block|backplate|riser|kabel)\b/i', $name)) return;
    if (!str_starts_with($url, 'https://') || !filter_var($url, FILTER_VALIDATE_URL)) return;
    if (!is_numeric($price) || $price <= 0) return;

    $price = round($price, 2);
    $status = 1;
    $restockDate = '';
    $restockDays = '';

    if ($restock !== null) {
      // Swedish shops can report midnight in Stockholm as the previous evening in UTC.
      $zone = new DateTimeZone('Europe/Stockholm');
      $today = new DateTimeImmutable('today', $zone);
      if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $restock)) return;
      try {
        $date = new DateTimeImmutable($restock, $zone);
      } catch (DateMalformedStringException) {
        return;
      }
      if (DateTimeImmutable::getLastErrors()) return;
      $date = $date->setTimezone($zone)->setTime(0, 0);
      if ($date <= $today) return;

      $status = 2;
      $restockDate = $date->format('Y-m-d');
      $restockDays = $today->diff($date)->days;
    }

    $this->offers["$source $url"] = compact(
      'source', 'name', 'url', 'price', 'status', 'restockDate', 'restockDays'
    );
  }

  public function sorted(): array {
    $cards = array_values($this->offers);
    usort($cards, static fn($a, $b) =>
      [$a['status'], $a['restockDate'], $a['price'], $a['name']] <=>
      [$b['status'], $b['restockDate'], $b['price'], $b['name']]
    );
    return $cards;
  }
}
