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
}
