<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class PsychomatrixHelper
{
    public static function calculate(string $birthDate, string $lang): array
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

        $digits = str_split(sprintf('%02d%02d%04d', $day, $month, $year));
        $first = array_sum(array_map('intval', $digits));
        $second = array_sum(str_split((string) $first));
        $firstDigit = (int) substr(sprintf('%02d', $day), 0, 1);
        $third = $first - (2 * $firstDigit);
        $fourth = array_sum(str_split((string) abs($third)));
        $pool = array_merge(
            $digits,
            str_split((string) $first),
            str_split((string) $second),
            str_split((string) abs($third)),
            str_split((string) $fourth)
        );

        $counts = array_fill(1, 9, 0);
        foreach ($pool as $digit) {
            $number = (int) $digit;
            if ($number >= 1 && $number <= 9) {
                $counts[$number]++;
            }
        }

        $detailed = [];
        $paragraphs = [];

        foreach ($counts as $number => $count) {
            $cell = Texts::cell($number, $count, $lang);
            $detailed[(string) $number] = [
                'count' => $count,
                'title' => $cell['title'],
                'description' => $cell['description'],
            ];
            $paragraphs[] = $cell['title'] . '. ' . $cell['description'];
        }

        return [
            'birth_date' => $birthDate,
            'language' => $lang,
            'working_numbers' => [
                'first' => $first,
                'second' => $second,
                'third' => $third,
                'fourth' => $fourth,
            ],
            'character' => implode("\n\n", $paragraphs),
            'qualities' => $detailed,
        ];
    }
}
