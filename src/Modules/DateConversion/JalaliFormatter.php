<?php

namespace PersianKit\Modules\DateConversion;

use PersianKit\Dependencies\Eram\Daynum\CivilDateTime;

defined('ABSPATH') || exit;

class JalaliFormatter
{
    private const NATIVE_TOKENS = [
        'B' => true,
        'h' => true,
        'H' => true,
        'g' => true,
        'G' => true,
        'i' => true,
        's' => true,
        'I' => true,
        'U' => true,
        'u' => true,
        'v' => true,
        'Z' => true,
        'O' => true,
        'P' => true,
        'p' => true,
        'e' => true,
        'T' => true,
    ];

    /**
     * Format a timestamp as a Jalali (Shamsi) date string.
     *
     * Returns dates with English digits — digit conversion is a separate concern.
     */
    public static function format(string $format, int|string $timestamp = '', ?\DateTimeZone $timezone = null): string
    {
        return self::formatDateTime($format, self::dateTime($timestamp, $timezone));
    }

    /**
     * The moment format() shows for $timestamp: a Unix timestamp or a date
     * string, now when empty, in $timezone (the site timezone by default).
     */
    public static function dateTime(int|string $timestamp = '', ?\DateTimeZone $timezone = null): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromMutable(self::resolveDateTime($timestamp, $timezone));
    }

    public static function formatDateTime(string $format, \DateTimeInterface $dateTime): string
    {
        $result = self::formatCompat($format, $dateTime, CivilDateTime::fromDateTime($dateTime));

        return apply_filters('persian_kit_date_display', $result, $format, $dateTime->getTimestamp(), $dateTime->getTimezone());
    }

    /**
     * Format a site-local MySQL datetime (post_date, comment_date), read in the
     * site timezone. Null when the value is empty, all zeros or unparseable.
     */
    public static function fromLocalMysql(string $format, ?string $local): ?string
    {
        $dateTime = self::localMysqlDateTime($local);

        return $dateTime ? self::formatDateTime($format, $dateTime) : null;
    }

    /**
     * Format a UTC MySQL datetime (post_date_gmt, comment_date_gmt), shown in
     * $displayTimezone (the site timezone by default). Null when the value is
     * empty, all zeros (drafts) or unparseable.
     */
    public static function fromGmtMysql(string $format, ?string $gmt, ?\DateTimeZone $displayTimezone = null): ?string
    {
        $dateTime = self::gmtMysqlDateTime($gmt, $displayTimezone);

        return $dateTime ? self::formatDateTime($format, $dateTime) : null;
    }

    /**
     * A site-local MySQL datetime in the site timezone, or null when it is
     * empty, all zeros or unparseable.
     */
    public static function localMysqlDateTime(?string $local): ?\DateTimeImmutable
    {
        return self::parseMysql($local, wp_timezone());
    }

    /**
     * A UTC MySQL datetime moved to $displayTimezone (the site timezone by
     * default), or null when it is empty, all zeros or unparseable.
     */
    public static function gmtMysqlDateTime(?string $gmt, ?\DateTimeZone $displayTimezone = null): ?\DateTimeImmutable
    {
        return self::parseMysql($gmt, new \DateTimeZone('UTC'))?->setTimezone($displayTimezone ?? wp_timezone());
    }

    /**
     * Format a "timestamp with offset" as passed to the date_i18n filter: the
     * offset is already added, so its UTC wall clock is the local time.
     */
    public static function fromOffsetTimestamp(string $format, int $timestampWithOffset, bool $gmt = false): string
    {
        $timezone = $gmt ? new \DateTimeZone('UTC') : wp_timezone();
        $dateTime = new \DateTimeImmutable(gmdate('Y-m-d H:i:s', $timestampWithOffset), $timezone);

        return self::formatDateTime($format, $dateTime);
    }

    /**
     * Format a timestamp as a Gregorian date string.
     *
     * Escape hatch when tier 2 (wp_date hook) is active.
     */
    public static function gregorianFormat(string $format, int|string $timestamp = '', ?\DateTimeZone $timezone = null): string
    {
        return self::resolveDateTime($timestamp, $timezone)->format($format);
    }

    private static function parseMysql(?string $value, \DateTimeZone $timezone): ?\DateTimeImmutable
    {
        $value = trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        try {
            return new \DateTimeImmutable($value, $timezone);
        } catch (\Exception) {
            return null;
        }
    }

    private static function resolveDateTime(int|string $timestamp, ?\DateTimeZone $timezone): \DateTime
    {
        $ts = self::resolveTimestamp($timestamp);
        $tz = $timezone ?? wp_timezone();

        $dateTime = new \DateTime('@' . $ts);
        $dateTime->setTimezone($tz);

        return $dateTime;
    }

    private static function resolveTimestamp(int|string $timestamp): int
    {
        if ($timestamp === '' || $timestamp === 0) {
            return time();
        }

        if (is_string($timestamp)) {
            return (int) strtotime($timestamp);
        }

        return $timestamp;
    }

    private static function formatCompat(string $format, \DateTimeInterface $dateTime, CivilDateTime $instant): string
    {
        $jalali = $instant->jalali();
        $year = $jalali->year();
        $month = $jalali->month();
        $day = $jalali->day();
        // Daynum WeekDay is ISO (1=Mon..7=Sun); % 7 matches PHP's 'w' (0=Sun..6=Sat).
        $weekday = $instant->weekDay()->value % 7;
        $jalaliWeekday = self::jalaliWeekdayNumber($weekday);
        $morning = $instant->hour() < 12;
        $dayOfYear = null;
        $names = null;

        $output = '';
        $length = strlen($format);

        // Preserve Persian Kit's historical morilog-style output while using
        // Daynum for the underlying calendar math.
        for ($i = 0; $i < $length; $i++) {
            $token = $format[$i];

            if ($token === '\\') {
                if ($i + 1 < $length) {
                    $output .= $format[$i + 1];
                    $i++;
                }
                continue;
            }

            if (isset(self::NATIVE_TOKENS[$token])) {
                $output .= $dateTime->format($token);
                continue;
            }

            $output .= match ($token) {
                'd' => sprintf('%02d', $day),
                'D' => ($names ??= CalendarNames::current())['weekdays_short'][$weekday],
                'j' => (string) $day,
                'l' => ($names ??= CalendarNames::current())['weekdays'][$weekday],
                'N' => (string) $jalaliWeekday,
                'S' => ($names ??= CalendarNames::current())['ordinal'],
                'w' => (string) ($jalaliWeekday - 1),
                'z' => (string) ($dayOfYear ??= $jalali->dayOfYear()),
                'W' => (string) (intdiv($dayOfYear ??= $jalali->dayOfYear(), 7) + 1),
                'F' => ($names ??= CalendarNames::current())['months'][$month],
                'm' => sprintf('%02d', $month),
                'M' => ($names ??= CalendarNames::current())['months_short'][$month],
                'n' => (string) $month,
                't' => (string) $jalali->daysInMonth(),
                'L' => $jalali->isLeapYear() ? '1' : '0',
                'o', 'Y' => (string) $year,
                'y' => sprintf('%02d', $year % 100),
                'a' => $morning ? ($names ??= CalendarNames::current())['am'] : ($names ??= CalendarNames::current())['pm'],
                'A' => $morning ? ($names ??= CalendarNames::current())['am_long'] : ($names ??= CalendarNames::current())['pm_long'],
                'c' => sprintf('%04d-%02d-%02dT%s', $year, $month, $day, $dateTime->format('H:i:sP')),
                'r' => sprintf(
                    '%s, %02d %s %d %s',
                    ($names ??= CalendarNames::current())['weekdays_short'][$weekday],
                    $day,
                    $names['months_short'][$month],
                    $year,
                    $dateTime->format('H:i:s P')
                ),
                default => $token,
            };
        }

        return $output;
    }

    private static function jalaliWeekdayNumber(int $gregorianWeekday): int
    {
        return (($gregorianWeekday + 1) % 7) + 1;
    }
}
