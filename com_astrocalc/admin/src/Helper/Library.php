<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class Library
{
    private static array $cache = [];

    public static function load(string $name): array
    {
        if (!isset(self::$cache[$name])) {
            $path = __DIR__ . '/data/' . $name . '.json';
            $json = is_file($path) ? file_get_contents($path) : '';
            $data = json_decode($json ?: '', true);
            self::$cache[$name] = is_array($data) ? $data : [];
        }

        return self::$cache[$name];
    }

    public static function lang(array $row, string $lang): string
    {
        $lang = LangHelper::normalize($lang);

        return (string) ($row[$lang] ?? $row['ru'] ?? '');
    }

    public static function traitTitle(string $key, string $lang): string
    {
        return self::lang(self::load('traits')[$key]['title'] ?? [], $lang);
    }

    public static function traitText(string $key, int $level, string $lang): string
    {
        $level = max(0, min(5, $level));

        return self::lang(self::load('traits')[$key][(string) $level] ?? [], $lang);
    }

    public static function cellTitle(int $number, string $lang): string
    {
        return self::lang(self::load('cells')[(string) $number]['title'] ?? [], $lang);
    }

    public static function cellText(int $number, int $level, string $lang): string
    {
        $level = max(0, min(4, $level));

        return self::lang(self::load('cells')[(string) $number][(string) $level] ?? [], $lang);
    }

    public static function natal(string $body, string $sign, string $lang): string
    {
        return self::lang(self::load('natal')[$body][$sign] ?? [], $lang);
    }

    public static function aspect(string $transit, string $aspect, string $natal, string $lang): string
    {
        $bank = self::load('aspects');
        $tone = in_array($aspect, ['square', 'opposition'], true) ? 'hard' : ($aspect === 'conjunction' ? 'join' : 'soft');
        $first = self::lang($bank['transit'][$transit][$aspect] ?? [], $lang);
        $second = self::lang($bank['natal'][$natal][$tone] ?? [], $lang);

        return trim($first . ' ' . $second);
    }
}
