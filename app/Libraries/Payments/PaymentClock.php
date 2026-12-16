<?php

declare(strict_types=1);

namespace App\Libraries\Payments;

use CodeIgniter\Database\BaseConnection;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class PaymentClock
{
    private const UTC = 'UTC';

    public static function nowForDatabase(BaseConnection $database): string
    {
        return self::formatForDatabase(new DateTimeImmutable('now', new DateTimeZone(self::UTC)), $database);
    }

    public static function afterMinutesForDatabase(BaseConnection $database, int $minutes): string
    {
        return self::formatForDatabase(
            (new DateTimeImmutable('now', new DateTimeZone(self::UTC)))->add(new DateInterval('PT' . $minutes . 'M')),
            $database,
        );
    }

    public static function toUnixTimestamp(string $value): int
    {
        return self::parse($value)->getTimestamp();
    }

    public static function toIso8601(string $value): string
    {
        return self::parse($value)
            ->setTimezone(new DateTimeZone(self::UTC))
            ->format('Y-m-d\TH:i:s\Z');
    }

    public static function toJakartaDisplay(string $value): string
    {
        return self::parse($value)
            ->setTimezone(new DateTimeZone('Asia/Jakarta'))
            ->format('d/m/Y H:i');
    }

    private static function formatForDatabase(DateTimeImmutable $value, BaseConnection $database): string
    {
        return $database->DBDriver === 'Postgre'
            ? $value->format('Y-m-d H:i:s.uP')
            : $value->format('Y-m-d H:i:s');
    }

    private static function parse(string $value): DateTimeImmutable
    {
        try {
            return new DateTimeImmutable(trim($value), new DateTimeZone(self::UTC));
        } catch (\Exception $exception) {
            throw new InvalidArgumentException('Payment timestamp is invalid.', previous: $exception);
        }
    }
}
