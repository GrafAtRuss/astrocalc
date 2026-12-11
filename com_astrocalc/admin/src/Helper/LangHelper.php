<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class LangHelper
{
    public const CODES = ['ru', 'uk', 'be', 'en'];

    public static function normalize(?string $lang, ?string $fallback = null): string
    {
        $lang = strtolower(str_replace('_', '-', trim((string) $lang)));

        if ($lang === '') {
            $lang = strtolower((string) ($fallback ?? ParamsHelper::get('default_lang', 'ru')));
        }

        foreach (self::CODES as $code) {
            if ($lang === $code || str_starts_with($lang, $code . '-')) {
                return $code;
            }
        }

        return 'ru';
    }

    public static function requestCode(?string $lang): string
    {
        $raw = strtolower(str_replace('_', '-', trim((string) $lang)));

        if ($raw === '') {
            $raw = strtolower((string) ParamsHelper::get('default_lang', 'ru'));
        }

        foreach (self::CODES as $code) {
            if ($raw === $code || str_starts_with($raw, $code . '-')) {
                return $code;
            }
        }

        foreach (self::installed() as $row) {
            $tag = strtolower($row['tag']);

            if ($raw === $row['code'] || $raw === $tag || str_starts_with($tag, $raw . '-') || str_starts_with($raw, $row['code'] . '-')) {
                return $row['code'];
            }
        }

        return 'ru';
    }

    public static function installed(): array
    {
        $found = [];

        try {
            $langs = \Joomla\CMS\Language\LanguageHelper::getInstalledLanguages(0);
        } catch (\Throwable $e) {
            $langs = [];
        }

        if (is_array($langs)) {
            foreach ($langs as $tag => $meta) {
                $tag = (string) $tag;
                $code = self::storageCode($tag);

                if ($code === '' || isset($found[$code])) {
                    continue;
                }

                $name = $tag;

                try {
                    $info = \Joomla\CMS\Language\LanguageHelper::getMetadata($tag);
                    if (is_array($info) && !empty($info['name'])) {
                        $name = (string) $info['name'];
                    }
                } catch (\Throwable $e) {
                    $name = $tag;
                }

                $found[$code] = ['code' => $code, 'tag' => $tag, 'name' => $name];
            }
        }

        if (!$found) {
            $found = [
                'ru' => ['code' => 'ru', 'tag' => 'ru-RU', 'name' => 'Русский'],
                'uk' => ['code' => 'uk', 'tag' => 'uk-UA', 'name' => 'Українська'],
                'be' => ['code' => 'be', 'tag' => 'be-BY', 'name' => 'Беларуская'],
                'en' => ['code' => 'en', 'tag' => 'en-GB', 'name' => 'English'],
            ];
        }

        return array_values($found);
    }

    public static function languageName(string $code): string
    {
        foreach (self::installed() as $row) {
            if ($row['code'] === $code) {
                return $row['name'] . ' (' . $row['tag'] . ')';
            }
        }

        return $code;
    }

    public static function storageCode(string $tag): string
    {
        $tag = strtolower(str_replace('_', '-', trim($tag)));

        foreach (self::CODES as $code) {
            if ($tag === $code || str_starts_with($tag, $code . '-')) {
                return $code;
            }
        }

        $primary = explode('-', $tag)[0];

        if (preg_match('/^[a-z]{2,8}$/', $primary)) {
            return $primary;
        }

        return substr($tag, 0, 16);
    }
}
