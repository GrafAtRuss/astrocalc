<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class HoroscopeHelper
{
    public const PERIODS = ['yesterday', 'today', 'tomorrow', 'day_after', 'week', 'month', 'year'];

    public static function get(string $birthDate, string $period, string $lang): array
    {
        $lang = LangHelper::normalize($lang);
        $parts = explode('-', $birthDate);

        if (count($parts) !== 3) {
            return ['error' => Texts::line('invalid_date', $lang)];
        }

        [$year, $month, $day] = array_map('intval', $parts);

        if (!checkdate($month, $day, $year)) {
            return ['error' => Texts::line('invalid_date', $lang)];
        }

        if (!in_array($period, self::PERIODS, true)) {
            $period = 'today';
        }

        $sign = Texts::signByDate($month, $day, $lang);
        $base = $period === 'week' || $period === 'month' || $period === 'year' ? $period : 'day';
        $text = Texts::horoscope($sign['key'], $base, $lang);

        if ($period === 'yesterday' || $period === 'tomorrow' || $period === 'day_after') {
            $text = Texts::line('period_' . $period, $lang) . ' ' . $text;
        }

        return [
            'birth_date' => $birthDate,
            'language' => $lang,
            'sign' => $sign['key'],
            'sign_name' => $sign['name'],
            'period' => $period,
            'period_name' => Texts::line('period_' . $period, $lang),
            'horoscope' => $text,
        ];
    }
}
