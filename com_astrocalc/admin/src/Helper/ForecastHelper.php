<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class ForecastHelper
{
    public static function build(array $data): array
    {
        $lang = LangHelper::normalize($data['lang'] ?? '');
        $period = (string) ($data['period'] ?? 'today');

        if (!in_array($period, HoroscopeHelper::PERIODS, true)) {
            $period = 'today';
        }

        try {
            $tz = new \DateTimeZone((string) ($data['timezone'] ?: 'UTC'));
        } catch (\Throwable $e) {
            return ['error' => Texts::line('invalid_datetime', $lang)];
        }

        $parts = explode('-', (string) ($data['birth_date'] ?? ''));

        if (count($parts) !== 3 || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
            return ['error' => Texts::line('invalid_date', $lang)];
        }

        $natal = NatalHelper::calculate(
            (string) $data['birth_date'],
            (string) ($data['birth_time'] ?? '12:00:00'),
            (float) ($data['latitude'] ?? 0),
            (float) ($data['longitude'] ?? 0),
            (string) $data['timezone'],
            $lang
        );

        if (isset($natal['error'])) {
            return $natal;
        }

        $now = new \DateTime('now', $tz);
        $window = self::window($now, $period);
        $stored = Store::forecastGet(Store::personKey($data), $lang, $window['key']);

        if (is_array($stored) && (int) ($stored['version'] ?? 0) >= 2 && !empty($stored['categories'])) {
            $stored['period'] = $period;
            $stored['period_name'] = Texts::line('period_' . $period, $lang);
            $stored['from_database'] = true;

            return $stored;
        }

        $natalLons = ['asc' => (float) $natal['ascendant']['longitude']];

        foreach ($natal['planets'] as $planet) {
            $natalLons[strtolower($planet['body'])] = (float) $planet['longitude'];
        }

        $sky = self::collect($window, $natalLons);
        $sun = null;

        foreach ($natal['planets'] as $planet) {
            if ($planet['body'] === 'Sun') {
                $sun = $planet;
                break;
            }
        }

        $categories = self::categories($window, $sky, (string) $data['birth_date'], $lang);
        $joined = [];

        foreach ($categories as $category) {
            $joined[] = $category['title'] . "\n\n" . $category['text'];
        }

        $payload = [
            'version' => 2,
            'birth_date' => $data['birth_date'],
            'language' => $lang,
            'sign' => $sun['sign'] ?? '',
            'sign_name' => $sun['sign_name'] ?? '',
            'period' => $period,
            'period_name' => Texts::line('period_' . $period, $lang),
            'period_key' => $window['key'],
            'horoscope' => trim(implode("\n\n", $joined)),
            'categories' => $categories,
            'sky' => $sky,
            'note' => Library::lang(Library::load('sky')['note'] ?? [], $lang),
            'from_database' => false,
        ];
        Store::forecastPut(Store::personKey($data), $lang, $window['key'], $payload);

        return $payload;
    }

    private static function window(\DateTime $now, string $period): array
    {
        if (in_array($period, ['yesterday', 'today', 'tomorrow', 'day_after'], true)) {
            $shift = ['yesterday' => -1, 'today' => 0, 'tomorrow' => 1, 'day_after' => 2][$period];
            $day = (clone $now)->modify(($shift >= 0 ? '+' : '') . $shift . ' day')->setTime(12, 0, 0);

            return [
                'mode' => 'day',
                'key' => 'day:' . $day->format('Y-m-d'),
                'anchor' => $day,
                'samples' => [$day],
                'bodies' => ['moon', 'sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn'],
                'need' => 1,
                'take' => 2,
            ];
        }

        if ($period === 'week') {
            $monday = (clone $now)->modify('-' . ((int) $now->format('N') - 1) . ' day')->setTime(12, 0, 0);
            $samples = [];

            for ($i = 0; $i < 7; $i++) {
                $samples[] = (clone $monday)->modify('+' . $i . ' day');
            }

            return [
                'mode' => 'week',
                'key' => 'week:' . $monday->format('o-\WW'),
                'anchor' => $samples[3],
                'samples' => $samples,
                'bodies' => ['sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn'],
                'need' => 2,
                'take' => 3,
            ];
        }

        if ($period === 'month') {
            $first = (clone $now)->modify('first day of this month')->setTime(12, 0, 0);
            $samples = [];

            for ($i = 0; $i < 28; $i += 3) {
                $samples[] = (clone $first)->modify('+' . $i . ' day');
            }

            return [
                'mode' => 'month',
                'key' => 'month:' . $first->format('Y-m'),
                'anchor' => (clone $first)->modify('+14 day'),
                'samples' => $samples,
                'bodies' => ['sun', 'mercury', 'venus', 'mars', 'jupiter', 'saturn'],
                'need' => 3,
                'take' => 3,
            ];
        }

        $jan = new \DateTime($now->format('Y') . '-01-01 12:00:00', $now->getTimezone());
        $samples = [];

        for ($m = 0; $m < 12; $m++) {
            $samples[] = (clone $jan)->modify('+' . $m . ' month');
        }

        return [
            'mode' => 'year',
            'key' => 'year:' . $now->format('Y'),
            'anchor' => $samples[6],
            'samples' => $samples,
            'bodies' => ['jupiter', 'saturn'],
            'need' => 3,
            'take' => 3,
        ];
    }

    private static function collect(array $window, array $natalLons): array
    {
        $bag = [];

        foreach ($window['samples'] as $sample) {
            $transit = NatalHelper::longitudes($sample);

            foreach (self::aspects($transit, $natalLons, $window['bodies']) as $hit) {
                $key = $hit['transit'] . '|' . $hit['natal'] . '|' . $hit['aspect'];

                if (!isset($bag[$key])) {
                    $bag[$key] = $hit;
                    $bag[$key]['count'] = 0;
                }

                $bag[$key]['count']++;

                if ($hit['orb'] < $bag[$key]['orb']) {
                    $bag[$key]['orb'] = $hit['orb'];
                    $bag[$key]['score'] = $hit['score'];
                }
            }
        }

        $rows = array_values(array_filter($bag, static function ($row) use ($window) {
            return $row['count'] >= $window['need'];
        }));

        if (!$rows && $window['mode'] === 'year') {
            $rows = array_values($bag);
        }

        usort($rows, static function ($a, $b) {
            return $b['score'] <=> $a['score'] ?: $b['count'] <=> $a['count'];
        });

        $picked = [];

        foreach (array_slice($rows, 0, 12) as $row) {
            $picked[] = [
                'transit' => $row['transit'],
                'natal' => $row['natal'],
                'aspect' => $row['aspect'],
                'orb' => $row['orb'],
                'days' => $row['count'],
            ];
        }

        return $picked;
    }

    private static function aspects(array $transit, array $natal, array $bodies): array
    {
        $angles = ['conjunction' => 0, 'sextile' => 60, 'square' => 90, 'trine' => 120, 'opposition' => 180];
        $orbs = ['conjunction' => 8.0, 'opposition' => 8.0, 'trine' => 6.0, 'square' => 6.0, 'sextile' => 4.0];
        $weight = ['sun' => 6, 'moon' => 5, 'asc' => 5, 'mercury' => 4, 'venus' => 4, 'mars' => 4, 'jupiter' => 3, 'saturn' => 3];
        $best = [];

        foreach ($bodies as $body) {
            if (!isset($transit[$body])) {
                continue;
            }

            foreach ($natal as $point => $lon) {
                $delta = abs($transit[$body] - $lon);
                $delta = fmod($delta, 360.0);
                if ($delta > 180) {
                    $delta = 360 - $delta;
                }

                foreach ($angles as $name => $angle) {
                    $orb = abs($delta - $angle);
                    $limit = $orbs[$name];

                    if ($body === 'moon') {
                        $limit += 1;
                    }

                    if (in_array($body, ['jupiter', 'saturn'], true)) {
                        $limit = min($limit, $name === 'sextile' ? 3.0 : 5.0);
                    }

                    if ($orb > $limit) {
                        continue;
                    }

                    $score = ($limit - $orb) * ($weight[$body] ?? 2) * ($weight[$point] ?? 2);
                    $key = $body . '|' . $point;

                    if (!isset($best[$key]) || $score > $best[$key]['score']) {
                        $best[$key] = [
                            'transit' => $body,
                            'natal' => $point,
                            'aspect' => $name,
                            'orb' => round($orb, 2),
                            'score' => $score,
                        ];
                    }
                }
            }
        }

        return array_values($best);
    }

    private static function prose(array $window, array $sky, string $birthDate, string $lang): string
    {
        $copy = Library::load('sky');
        $parts = [];
        $anchor = $window['anchor'];
        $parts[] = self::intro($window, $copy, $lang);

        if ($window['mode'] === 'day') {
            $moon = Texts::signFromLongitude(NatalHelper::longitudes($anchor)['moon'], $lang);
            $parts[] = strtr(Library::lang($copy['moon_lead'] ?? [], $lang), ['{sign}' => $moon['name']])
                . ' ' . Library::lang($copy['moon'][$moon['key']] ?? [], $lang);
        }

        if ($window['mode'] !== 'year') {
            $phase = self::solarPhase($birthDate, $anchor);
            $parts[] = Library::lang($copy['phase'][(string) $phase] ?? [], $lang);
        }

        foreach ($sky as $hit) {
            $transit = Texts::line('body_' . $hit['transit'], $lang);
            $natal = Library::lang($copy['natal_to'][$hit['natal']] ?? [], $lang);
            $phrase = Library::lang($copy['aspect_phrase'][$hit['aspect']] ?? [], $lang);
            $meaning = Library::aspect($hit['transit'], $hit['aspect'], $hit['natal'], $lang);
            $line = strtr(Library::lang($copy['aspect_lead'] ?? [], $lang), [
                '{transit}' => $transit,
                '{aspect}' => $phrase,
                '{natal}' => $natal,
                '{text}' => $meaning,
            ]);
            $parts[] = trim($line);
        }

        if (!$sky) {
            $parts[] = Library::lang($copy['quiet'][$window['mode']] ?? [], $lang);
        }

        $tone = self::tone($sky);
        $parts[] = Library::lang($copy['closing'][$window['mode']][$tone] ?? [], $lang);

        return trim(implode("\n\n", array_filter($parts, static function ($part) {
            return trim((string) $part) !== '';
        })));
    }

    private static function intro(array $window, array $copy, string $lang): string
    {
        $anchor = $window['anchor'];
        $label = self::formatDay($anchor, $lang);

        if ($window['mode'] === 'week') {
            $start = $window['samples'][0];
            $end = $window['samples'][6];
            $label = self::formatDay($start, $lang) . ' – ' . self::formatDay($end, $lang);
        } elseif ($window['mode'] === 'month') {
            $label = self::monthName((int) $anchor->format('n'), $lang) . ' ' . $anchor->format('Y');
        } elseif ($window['mode'] === 'year') {
            $label = $anchor->format('Y');
        }

        return strtr(Library::lang($copy['intro'][$window['mode']] ?? [], $lang), ['{label}' => $label]);
    }

    private static function formatDay(\DateTime $day, string $lang): string
    {
        $month = self::monthName((int) $day->format('n'), $lang);

        if ($lang === 'en') {
            return $month . ' ' . $day->format('j, Y');
        }

        return $day->format('j') . ' ' . $month . ' ' . $day->format('Y');
    }

    private static function monthName(int $month, string $lang): string
    {
        $names = Library::load('sky')['months'][$lang] ?? Library::load('sky')['months']['ru'] ?? [];

        return (string) ($names[$month - 1] ?? $month);
    }

    private static function solarPhase(string $birthDate, \DateTime $anchor): int
    {
        $birth = \DateTime::createFromFormat('Y-m-d', $birthDate, $anchor->getTimezone());

        if (!$birth) {
            return 0;
        }

        $start = \DateTime::createFromFormat('Y-m-d', $anchor->format('Y') . $birth->format('-m-d'), $anchor->getTimezone());

        if (!$start) {
            return 0;
        }

        $start->setTime(0, 0, 0);
        $day = (clone $anchor)->setTime(0, 0, 0);

        if ($start > $day) {
            $start->modify('-1 year');
        }

        $days = (int) $start->diff($day)->days;

        return min(11, (int) floor($days / 30.436875));
    }

    private static function tone(array $sky): string
    {
        $hard = 0;
        $soft = 0;

        foreach ($sky as $hit) {
            if (in_array($hit['aspect'], ['square', 'opposition'], true)) {
                $hard++;
            } elseif (in_array($hit['aspect'], ['trine', 'sextile'], true)) {
                $soft++;
            }
        }

        if ($hard > $soft) {
            return 'hard';
        }

        if ($soft > $hard) {
            return 'soft';
        }

        return 'mixed';
    }

    private static function categories(array $window, array $sky, string $birthDate, string $lang): array
    {
        $bank = Library::load('scores');
        $out = [];

        foreach (['general', 'love', 'work', 'health'] as $key) {
            $hits = $key === 'general' ? $sky : array_values(array_filter($sky, static function ($hit) use ($key) {
                return in_array($key, self::tags($hit), true);
            }));
            $score = self::scoreOf($hits);
            $lines = [];

            if ($key === 'general') {
                $lines[] = self::intro($window, Library::load('sky'), $lang);

                if ($window['mode'] === 'day') {
                    $moon = Texts::signFromLongitude(NatalHelper::longitudes($window['anchor'])['moon'], $lang);
                    $copy = Library::load('sky');
                    $lines[] = strtr(Library::lang($copy['moon_lead'] ?? [], $lang), ['{sign}' => $moon['name']])
                        . ' ' . Library::lang($copy['moon'][$moon['key']] ?? [], $lang);
                }

                if ($window['mode'] !== 'year') {
                    $lines[] = Library::lang(Library::load('sky')['phase'][(string) self::solarPhase($birthDate, $window['anchor'])] ?? [], $lang);
                }
            }

            $lines[] = strtr(Library::lang($bank['score'] ?? [], $lang), ['{score}' => (string) $score]);
            $take = $window['mode'] === 'day' ? 1 : 2;
            $used = 0;

            foreach (array_slice($hits, 0, $take) as $hit) {
                $lines[] = self::aspectLine($hit, $lang);
                $used++;
            }

            if ($used === 0) {
                $lines[] = Library::lang($bank['categories'][$key]['quiet'] ?? [], $lang);
            }

            $band = $score <= 3 ? 'low' : ($score <= 5 ? 'uneven' : ($score <= 7 ? 'steady' : 'high'));
            $lines[] = Library::lang($bank['categories'][$key][$band] ?? [], $lang);
            $out[] = [
                'key' => $key,
                'title' => Library::lang($bank['categories'][$key]['title'] ?? [], $lang),
                'score' => $score,
                'text' => trim(implode("\n\n", array_filter($lines, static function ($line) {
                    return trim((string) $line) !== '';
                }))),
            ];
        }

        return $out;
    }

    private static function tags(array $hit): array
    {
        $points = [$hit['transit'], $hit['natal']];
        $tags = ['general'];

        if (array_intersect($points, ['venus', 'moon', 'mars'])) {
            $tags[] = 'love';
        }

        if (array_intersect($points, ['sun', 'mercury', 'saturn', 'jupiter', 'mars'])) {
            $tags[] = 'work';
        }

        if (array_intersect($points, ['mars', 'moon', 'saturn', 'asc', 'sun'])) {
            $tags[] = 'health';
        }

        return $tags;
    }

    private static function scoreOf(array $hits): int
    {
        if (!$hits) {
            return 6;
        }

        $sum = 0.0;

        foreach (array_slice($hits, 0, 3) as $hit) {
            $aspect = $hit['aspect'];

            if ($aspect === 'trine') {
                $sign = 1.6;
            } elseif ($aspect === 'sextile') {
                $sign = 1.0;
            } elseif ($aspect === 'conjunction') {
                $sign = in_array($hit['transit'], ['saturn', 'mars'], true) ? -0.4 : 0.8;
            } elseif ($aspect === 'square') {
                $sign = -1.6;
            } else {
                $sign = -1.4;
            }

            $sum += $sign * max(0.35, 1 - ((float) $hit['orb'] / 8));
        }

        return (int) max(1, min(10, (int) round(6 + $sum)));
    }

    private static function aspectLine(array $hit, string $lang): string
    {
        $copy = Library::load('sky');
        $meaning = Library::aspect($hit['transit'], $hit['aspect'], $hit['natal'], $lang);

        return trim(strtr(Library::lang($copy['aspect_lead'] ?? [], $lang), [
            '{transit}' => Texts::line('body_' . $hit['transit'], $lang),
            '{aspect}' => Library::lang($copy['aspect_phrase'][$hit['aspect']] ?? [], $lang),
            '{natal}' => Library::lang($copy['natal_to'][$hit['natal']] ?? [], $lang),
            '{text}' => $meaning,
        ]));
    }
}
