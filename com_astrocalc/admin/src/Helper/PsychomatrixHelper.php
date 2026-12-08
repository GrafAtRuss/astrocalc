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

        $lines = [
            'purpose' => [1, 4, 7],
            'family' => [2, 5, 8],
            'stability' => [3, 6, 9],
            'esteem' => [1, 2, 3],
            'prosperity' => [4, 5, 6],
            'talent' => [7, 8, 9],
            'spirit' => [1, 5, 9],
            'temper' => [3, 5, 7],
        ];
        $qualities = [];
        $traits = [];
        $paragraphs = [];

        for ($number = 1; $number <= 9; $number++) {
            $count = $counts[$number];
            $level = $count >= 4 ? 4 : $count;
            $title = Library::cellTitle($number, $lang);
            $text = Library::cellText($number, $level, $lang);
            $qualities[] = [
                'key' => (string) $number,
                'title' => $title,
                'description' => $text,
            ];
            $paragraphs[] = $title . '. ' . $text;
        }

        foreach ($lines as $key => $cells) {
            $sum = $counts[$cells[0]] + $counts[$cells[1]] + $counts[$cells[2]];
            $level = 0;

            if ($sum >= 7) {
                $level = 5;
            } elseif ($sum >= 5) {
                $level = 4;
            } elseif ($sum >= 3) {
                $level = 3;
            } elseif ($sum === 2) {
                $level = 2;
            } elseif ($sum === 1) {
                $level = 1;
            }

            $title = Library::traitTitle($key, $lang);
            $text = Library::traitText($key, $level, $lang);
            $traits[] = [
                'key' => $key,
                'title' => $title,
                'description' => $text,
            ];
            $paragraphs[] = $title . '. ' . $text;
        }

        return [
            'birth_date' => $birthDate,
            'language' => $lang,
            'character' => implode("\n\n", $paragraphs),
            'qualities' => $qualities,
            'traits' => $traits,
        ];
    }
}
