<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class BiorhythmHelper
{
    private const CYCLES = [
        'physical' => 23,
        'emotional' => 28,
        'intellectual' => 33,
    ];

    public static function calculate(string $birthDate, string $onDate, string $timezone, string $lang): array
    {
        $lang = LangHelper::normalize($lang);

        try {
            $tz = new \DateTimeZone($timezone !== '' ? $timezone : 'UTC');
        } catch (\Throwable $e) {
            return ['error' => Texts::line('invalid_datetime', $lang)];
        }

        $birth = \DateTime::createFromFormat('Y-m-d', $birthDate, $tz);
        $on = \DateTime::createFromFormat('Y-m-d', $onDate !== '' ? $onDate : 'now', $tz);

        if ($onDate === '') {
            $on = new \DateTime('now', $tz);
        }

        if (!$birth || !$on) {
            return ['error' => Texts::line('invalid_date', $lang)];
        }

        $birth->setTime(0, 0, 0);
        $on->setTime(0, 0, 0);

        if ($on < $birth) {
            return ['error' => Texts::line('invalid_date', $lang)];
        }

        $days = (int) $birth->diff($on)->days;
        $bank = Library::load('biorhythm');
        $cycles = [];
        $high = 0;
        $low = 0;

        foreach (self::CYCLES as $key => $period) {
            $value = sin(2 * M_PI * $days / $period);
            $prev = sin(2 * M_PI * ($days - 1) / $period);
            $next = sin(2 * M_PI * ($days + 1) / $period);
            $critical = ($prev * $value < 0) || ($value * $next < 0);
            $percent = (int) round($value * 100);
            $phase = self::phase($percent, $critical);
            $cycles[] = [
                'key' => $key,
                'title' => Library::lang($bank['title'][$key] ?? [], $lang),
                'percent' => $percent,
                'phase' => $phase,
                'critical' => $critical,
                'description' => Library::lang($bank['text'][$key][$phase] ?? [], $lang),
            ];

            if (in_array($phase, ['high', 'positive'], true)) {
                $high++;
            }

            if (in_array($phase, ['low', 'negative', 'critical'], true)) {
                $low++;
            }
        }

        $summaryKey = $high > $low ? 'up' : ($low > $high ? 'down' : 'mixed');

        return [
            'birth_date' => $birth->format('Y-m-d'),
            'date' => $on->format('Y-m-d'),
            'day' => $days,
            'language' => $lang,
            'summary' => Library::lang($bank['summary'][$summaryKey] ?? [], $lang),
            'cycles' => $cycles,
        ];
    }

    private static function phase(int $percent, bool $critical): string
    {
        if ($critical) {
            return 'critical';
        }

        if ($percent >= 50) {
            return 'high';
        }

        if ($percent <= -50) {
            return 'low';
        }

        if ($percent < -10) {
            return 'negative';
        }

        if ($percent > 10) {
            return 'positive';
        }

        return 'flat';
    }
}
