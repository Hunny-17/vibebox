<?php

final class ListeningPeriod
{
    public static function zone(mixed $name): ?DateTimeZone
    {
        return is_string($name) && strlen($name) <= 64
            && in_array($name, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ? new DateTimeZone($name) : null;
    }

    public static function date(mixed $value, DateTimeZone $zone): ?DateTimeImmutable
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) || $value < '1971-01-01' || $value > '2099-12-31') return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $zone);
        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    public static function dashboard(string $range, DateTimeImmutable $now): array
    {
        $day = $now->setTime(0, 0);
        $start = match ($range) {
            '7', '30', '90' => $day->modify('-' . ((int) $range - 1) . ' days'),
            'year' => $day->modify('first day of January'),
            default => null,
        };
        return [$start, $day->modify('+1 day')];
    }

    public static function wrapped(string $period, DateTimeImmutable $now): array
    {
        $year = preg_match('/^\d{4}$/D', $period) === 1;
        $start = self::date($period . ($year ? '-01-01' : '-01'), $now->getTimezone());
        if (!$start || $start > $now) return self::wrapped($now->format($year ? 'Y' : 'Y-m'), $now);
        return [$start, $start->modify($year ? '+1 year' : '+1 month'), $period, $year ? 'year' : 'month'];
    }
}
