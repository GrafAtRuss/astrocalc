<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class Texts
{
    private static ?array $data = null;

    public static function line(string $key, string $lang): string
    {
        $lang = LangHelper::normalize($lang);
        $row = self::data()['lines'][$key] ?? null;

        return is_array($row) ? ($row[$lang] ?? $row['ru'] ?? $key) : $key;
    }

    public static function cell(int $number, int $count, string $lang): array
    {
        $lang = LangHelper::normalize($lang);
        $cell = self::data()['cells'][(string) $number] ?? [];
        $level = $count >= 4 ? '4' : (string) max(0, $count);

        return [
            'title' => $cell['title'][$lang] ?? $cell['title']['ru'] ?? (string) $number,
            'description' => $cell[$level][$lang] ?? $cell[$level]['ru'] ?? '',
        ];
    }

    public static function horoscope(string $sign, string $span, string $lang): string
    {
        $lang = LangHelper::normalize($lang);
        $row = self::data()['horoscope'][$sign][$span] ?? [];

        return $row[$lang] ?? $row['ru'] ?? '';
    }

    public static function signFromLongitude(float $longitude, string $lang): array
    {
        $keys = ['aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo', 'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces'];
        $key = $keys[((int) floor($longitude / 30)) % 12];

        return self::named($key, $lang);
    }

    public static function signByDate(int $month, int $day, string $lang): array
    {
        $md = $month * 100 + $day;
        $ranges = [
            ['capricorn', 1222, 1231],
            ['capricorn', 101, 119],
            ['aquarius', 120, 218],
            ['pisces', 219, 320],
            ['aries', 321, 419],
            ['taurus', 420, 520],
            ['gemini', 521, 620],
            ['cancer', 621, 722],
            ['leo', 723, 822],
            ['virgo', 823, 922],
            ['libra', 923, 1022],
            ['scorpio', 1023, 1121],
            ['sagittarius', 1122, 1221],
        ];

        foreach ($ranges as [$key, $from, $to]) {
            if ($md >= $from && $md <= $to) {
                return self::named($key, $lang);
            }
        }

        return self::named('capricorn', $lang);
    }

    private static function named(string $key, string $lang): array
    {
        $lang = LangHelper::normalize($lang);
        $names = self::data()['signs'][$key] ?? [];

        return ['key' => $key, 'name' => $names[$lang] ?? $names['ru'] ?? $key];
    }

    private static function data(): array
    {
        if (self::$data === null) {
            $json = file_get_contents(__DIR__ . '/texts.json');
            self::$data = json_decode($json ?: '{}', true) ?: [];
        }

        return self::$data;
    }
}
