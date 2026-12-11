<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class ForecastHelper
{
    public static function build(array $data): array
    {
        $lang = LangHelper::requestCode($data['lang'] ?? '');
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

        $sign = self::resolveSign($data, $lang);
        $now = new \DateTime('now', $tz);
        $window = self::window($now, $period);
        $storeKey = sha1('sign|' . $sign['key']);
        $stored = Store::forecastGet($storeKey, $lang, $window['key']);

        if (is_array($stored) && (int) ($stored['version'] ?? 0) >= 4 && ($stored['sign'] ?? '') === $sign['key'] && !empty($stored['categories'])) {
            $stored['period'] = $period;
            $stored['period_name'] = Texts::line('period_' . $period, $lang);
            $stored['from_database'] = true;

            return $stored;
        }

        $sky = self::collect($window, self::signChart($sign['key']));
        $categories = self::categories($window, $sky, $sign['birth'], $lang);
        $voice = trim($sign['name'] . '. ' . self::signForecast($sign['key'], $lang));

        foreach ($categories as &$category) {
            if (($category['key'] ?? '') === 'general' && $voice !== '') {
                $category['text'] = trim($voice . "\n\n" . (string) ($category['text'] ?? ''));
            }
        }
        unset($category);

        $joined = [];

        foreach ($categories as $category) {
            $joined[] = $category['title'] . "\n\n" . $category['text'];
        }

        $payload = [
            'version' => 4,
            'birth_date' => $data['birth_date'],
            'language' => $lang,
            'sign' => $sign['key'],
            'sign_name' => $sign['name'],
            'sign_glyph' => $sign['glyph'],
            'sign_line' => $sign['line'],
            'period' => $period,
            'period_name' => Texts::line('period_' . $period, $lang),
            'period_key' => $window['key'],
            'horoscope' => trim(implode("\n\n", $joined)),
            'categories' => $categories,
            'sky' => $sky,
            'note' => Library::lang(Library::load('sky')['note'] ?? [], $lang),
            'from_database' => false,
        ];
        Store::forecastPut($storeKey, $lang, $window['key'], $payload);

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

    private const GLYPH = [
        'aries' => '♈', 'taurus' => '♉', 'gemini' => '♊', 'cancer' => '♋', 'leo' => '♌', 'virgo' => '♍',
        'libra' => '♎', 'scorpio' => '♏', 'sagittarius' => '♐', 'capricorn' => '♑', 'aquarius' => '♒', 'pisces' => '♓',
    ];

    private const SIGN_DAY = [
        'aries' => '2000-04-05',
        'taurus' => '2000-05-05',
        'gemini' => '2000-06-05',
        'cancer' => '2000-07-07',
        'leo' => '2000-08-07',
        'virgo' => '2000-09-07',
        'libra' => '2000-10-07',
        'scorpio' => '2000-11-07',
        'sagittarius' => '2000-12-07',
        'capricorn' => '2000-01-05',
        'aquarius' => '2000-02-04',
        'pisces' => '2000-03-06',
    ];

    private static function resolveSign(array $data, string $lang): array
    {
        $keys = array_keys(self::SIGN_DAY);
        $asked = strtolower(trim((string) ($data['sign'] ?? '')));

        if (!in_array($asked, $keys, true)) {
            $parts = explode('-', (string) ($data['birth_date'] ?? ''));
            $asked = Texts::signByDate((int) ($parts[1] ?? 1), (int) ($parts[2] ?? 1), $lang)['key'];
        }

        $bits = explode('-', self::SIGN_DAY[$asked]);
        $named = Texts::signByDate((int) $bits[1], (int) $bits[2], $lang);

        return [
            'key' => $asked,
            'name' => $named['name'],
            'glyph' => self::GLYPH[$asked] ?? '',
            'line' => self::signLine($asked, $lang),
            'birth' => self::SIGN_DAY[$asked],
        ];
    }

    private static function signForecast(string $sign, string $lang): string
    {
        $lines = [
            'aries' => ['ru' => 'У Овна день берётся с разгона: решение приходит раньше совета, а чужой темп только путает.', 'uk' => 'В Овна день береться з розгону: рішення приходить раніше за пораду, а чужий темп лише плутає.', 'be' => 'У Авена дзень бярэцца з разгону: рашэнне прыходзіць раней за параду, а чужы тэмп толькі блытае.', 'en' => 'Aries takes the day at a run: the decision comes before the advice, and someone else’s pace only confuses it.'],
            'taurus' => ['ru' => 'Тельцу полезно не трогать то, что уже стоит крепко. Новая суета дешевле отказа.', 'uk' => 'Тельцю корисно не чіпати те, що вже стоїть міцно. Нова метушня дешевша за відмову.', 'be' => 'Цяльцу карысна не чапаць тое, што ўжо стаіць моцна. Новая мітуснё таннейшая за адмову.', 'en' => 'Taurus does better not to move what already stands firm. Fresh fuss costs less than a refusal.'],
            'gemini' => ['ru' => 'Близнецам хватает одного ясного разговора. Второе мнение можно оставить на потом.', 'uk' => 'Близнюкам вистачає однієї ясної розмови. Другу думку можна лишити на потім.', 'be' => 'Блізнятам хапае адной яснай размовы. Другую думку можна пакінуць на потым.', 'en' => 'Gemini needs one clear conversation. The second opinion can wait.'],
            'cancer' => ['ru' => 'Раку важнее свои люди, чем общий шум. Настроение сегодня ведёт вернее расписания.', 'uk' => 'Раку важливіші свої люди, ніж загальний шум. Настрій сьогодні веде певніше за розклад.', 'be' => 'Раку важнейшыя свае людзі, чым агульны шум. Настрой сёння вядзе пэўней за расклад.', 'en' => 'Cancer’s own people matter more than the general noise. Mood leads more surely than a timetable.'],
            'leo' => ['ru' => 'Льву нужно, чтобы дело было видно. Тёплый жест к своим сильнее громкой сцены.', 'uk' => 'Леву треба, щоб справа була видна. Теплий жест до своїх сильніший за гучну сцену.', 'be' => 'Ільву трэба, каб справа была бачная. Цёплы жэст да сваіх мацнейшы за гучную сцэну.', 'en' => 'Leo needs the work to be seen. A warm gesture to one’s own is stronger than a loud scene.'],
            'virgo' => ['ru' => 'Дева ловит мелкий сбой раньше других. Починить одно — и день становится ровным.', 'uk' => 'Діва ловить дрібний збій раніше за інших. Полагодити одне — і день стає рівним.', 'be' => 'Дзева ловіць дробны збой раней за іншых. Паправіць адно — і дзень становіцца роўным.', 'en' => 'Virgo catches a small fault before the others. Mend one thing and the day levels out.'],
            'libra' => ['ru' => 'Весам нужен ровный тон между двумя сторонами. Резкий край сегодня только портит договор.', 'uk' => 'Терезам потрібен рівний тон між двома сторонами. Різкий край сьогодні лише псує домовленість.', 'be' => 'Шалям патрэбны роўны тон паміж двума бакамі. Рэзкі край сёння толькі псуе дамову.', 'en' => 'Libra needs an even tone between two sides. A sharp edge only spoils the agreement.'],
            'scorpio' => ['ru' => 'Скорпион держит глубину при себе. Доверие, которое уже есть, сегодня ценнее новой тайны.', 'uk' => 'Скорпіон тримає глибину при собі. Довіра, яка вже є, сьогодні цінніша за нову таємницю.', 'be' => 'Скарпіён трымае глыбіню пры сабе. Давер, які ўжо ёсць, сёння каштоўнейшы за новую тайну.', 'en' => 'Scorpio keeps the depth private. Trust that is already there is worth more than a new secret.'],
            'sagittarius' => ['ru' => 'Стрельца тянет дальше привычной клетки. Смысл сегодня важнее удобного короткого ответа.', 'uk' => 'Стрільця тягне далі за звичну клітку. Сенс сьогодні важливіший за зручну коротку відповідь.', 'be' => 'Стральца цягне далей за звыклую клетку. Сэнс сёння важнейшы за зручны кароткі адказ.', 'en' => 'Sagittarius is pulled past the usual cage. Meaning matters more than a comfortable short answer.'],
            'capricorn' => ['ru' => 'Козерог считает срок, а не настроение. Один законченный шаг стоит трёх обещаний.', 'uk' => 'Козоріг рахує строк, а не настрій. Один закінчений крок вартий трьох обіцянок.', 'be' => 'Казярог лічыць тэрмін, а не настрой. Адзін скончаны крок варты трох абяцанняў.', 'en' => 'Capricorn counts the term, not the mood. One finished step is worth three promises.'],
            'aquarius' => ['ru' => 'Водолей смотрит на общее правило сбоку. Свои сегодня собираются по идее, не по привычке.', 'uk' => 'Водолій дивиться на спільне правило збоку. Свої сьогодні збираються за ідеєю, не за звичкою.', 'be' => 'Вадалей глядзіць на агульнае правіла збоку. Свае сёння збіраюцца па ідэі, не па звычцы.', 'en' => 'Aquarius looks at the shared rule from the side. One’s own people gather by an idea, not by habit.'],
            'pisces' => ['ru' => 'Рыбы слышат недосказанное. Границу между своим и чужим сегодня лучше провести вслух.', 'uk' => 'Риби чують недомовлене. Межу між своїм і чужим сьогодні краще провести вголос.', 'be' => 'Рыбы чуюць недаказанае. Мяжу паміж сваім і чужым сёння лепей правесці ўголас.', 'en' => 'Pisces hears what was left unsaid. The line between one’s own and another’s is better said aloud.'],
        ];
        $row = $lines[$sign] ?? [];

        return (string) ($row[$lang] ?? $row['ru'] ?? '');
    }

    private static function signChart(string $sign): array
    {
        $index = array_search($sign, array_keys(self::SIGN_DAY), true);
        $index = $index === false ? 0 : (int) $index;
        $sun = $index * 30 + 15;
        $wrap = static function (float $deg): float {
            $deg = fmod($deg, 360.0);

            return $deg < 0 ? $deg + 360.0 : $deg;
        };

        return [
            'asc' => $wrap($sun - 15),
            'sun' => (float) $sun,
            'moon' => $wrap($sun + 103 + $index * 11),
            'mercury' => $wrap($sun + 22),
            'venus' => $wrap($sun + 47 + $index * 3),
            'mars' => $wrap($sun + 128),
            'jupiter' => $wrap($sun + 176 + $index * 5),
            'saturn' => $wrap($sun + 214),
            'uranus' => $wrap($sun + 250),
            'neptune' => $wrap($sun + 281),
            'pluto' => $wrap($sun + 309),
        ];
    }

    private static function signLine(string $sign, string $lang): string
    {
        $lines = [
            'aries' => ['ru' => 'Прямой ход и быстрый запал: решение приходит раньше сомнения.', 'uk' => 'Прямий хід і швидкий запал: рішення приходить раніше за сумнів.', 'be' => 'Прамы ход і хуткі запал: рашэнне прыходзіць раней за сумненне.', 'en' => 'A straight move and a quick spark: the decision comes before the doubt.'],
            'taurus' => ['ru' => 'Держит выбранное и не любит суету вокруг своего.', 'uk' => 'Тримає вибране і не любить метушню навколо свого.', 'be' => 'Трымае абранае і не любіць мітусні вакол свайго.', 'en' => 'Holds what was chosen and dislikes fuss around it.'],
            'gemini' => ['ru' => 'Два взгляда сразу: слово легко, внимание прыгает дальше.', 'uk' => 'Два погляди одразу: слово легке, увага стрибає далі.', 'be' => 'Два позіркі адразу: слова лёгкае, увага скача далей.', 'en' => 'Two views at once: the word is light and attention moves on.'],
            'cancer' => ['ru' => 'Дом и свои люди важнее шума. Настроение ведёт день.', 'uk' => 'Дім і свої люди важливіші за шум. Настрій веде день.', 'be' => 'Дом і свае людзі важнейшыя за шум. Настрой вядзе дзень.', 'en' => 'Home and one\'s own people matter more than noise. Mood leads the day.'],
            'leo' => ['ru' => 'Хочет, чтобы дело было видно, и греет тех, кого признал.', 'uk' => 'Хоче, щоб справа була видна, і гріє тих, кого визнав.', 'be' => 'Хоча, каб справа была бачная, і грэе тых, каго прызнаў.', 'en' => 'Wants the work to be seen, and warms the people who are recognised.'],
            'virgo' => ['ru' => 'Замечает мелкий сбой и чинит его раньше, чем скажет вслух.', 'uk' => 'Помічає дрібний збій і лагодить його раніше, ніж скаже вголос.', 'be' => 'Заўважае дробны збой і ладзіць яго раней, чым скажа ўголас.', 'en' => 'Notices a small fault and mends it before saying it aloud.'],
            'libra' => ['ru' => 'Ищет ровный тон между двумя сторонами и не любит резкий край.', 'uk' => 'Шукає рівний тон між двома сторонами і не любить різкий край.', 'be' => 'Шукае роўны тон паміж двума бакамі і не любіць рэзкі край.', 'en' => 'Looks for an even tone between two sides and dislikes a sharp edge.'],
            'scorpio' => ['ru' => 'Держит глубину при себе. Доверие редкое и надолго.', 'uk' => 'Тримає глибину при собі. Довіра рідкісна і надовго.', 'be' => 'Трымае глыбіню пры сабе. Давер рэдкі і надоўга.', 'en' => 'Keeps the depth private. Trust is rare and lasts.'],
            'sagittarius' => ['ru' => 'Тянет дальше горизонта. Смысл важнее удобной клетки.', 'uk' => 'Тягне далі за обрій. Сенс важливіший за зручну клітку.', 'be' => 'Цягне далей за гарызонт. Сэнс важнейшы за зручную клетку.', 'en' => 'Pulls past the horizon. Meaning matters more than a comfortable cage.'],
            'capricorn' => ['ru' => 'Строит шаг за шагом и считает срок, а не настроение.', 'uk' => 'Будує крок за кроком і рахує строк, а не настрій.', 'be' => 'Будуе крок за крокам і лічыць тэрмін, а не настрой.', 'en' => 'Builds step by step and counts the term, not the mood.'],
            'aquarius' => ['ru' => 'Смотрит на общее правило сбоку и собирает своих по идее.', 'uk' => 'Дивиться на спільне правило збоку і збирає своїх за ідеєю.', 'be' => 'Глядзіць на агульнае правіла збоку і збірае сваіх па ідэі.', 'en' => 'Looks at the shared rule from the side and gathers people by an idea.'],
            'pisces' => ['ru' => 'Слышит недосказанное. Граница между своим и чужим бывает тонкой.', 'uk' => 'Чує недомовлене. Межа між своїм і чужим буває тонкою.', 'be' => 'Чуе недаказанае. Мяжа паміж сваім і чужым бывае тонкая.', 'en' => 'Hears what was left unsaid. The line between one\'s own and another\'s can be thin.'],
        ];
        $row = $lines[$sign] ?? [];

        return (string) ($row[$lang] ?? $row['ru'] ?? '');
    }

    public static function signKeys(): array
    {
        return array_keys(self::SIGN_DAY);
    }

    public static function siteTimezone(): \DateTimeZone
    {
        try {
            $name = (string) \Joomla\CMS\Factory::getApplication()->get('offset', 'UTC');

            return new \DateTimeZone($name !== '' ? $name : 'UTC');
        } catch (\Throwable $e) {
            return new \DateTimeZone('UTC');
        }
    }

    public static function aiState(string $sign, string $lang, string $period): array
    {
        if (!isset(self::SIGN_DAY[$sign]) || !in_array($period, HoroscopeHelper::PERIODS, true)) {
            return [];
        }

        $window = self::window(new \DateTime('now', self::siteTimezone()), $period);
        $stored = Store::forecastGet(sha1('sign|' . $sign), $lang, $window['key']);

        return is_array($stored) ? $stored : [];
    }

    public static function compose(string $sign, string $lang, string $period): array
    {
        if (!isset(self::SIGN_DAY[$sign])) {
            $sign = 'aries';
        }

        if (!in_array($period, HoroscopeHelper::PERIODS, true)) {
            $period = 'today';
        }

        $zone = self::siteTimezone();
        $window = self::window(new \DateTime('now', $zone), $period);
        $named = self::resolveSign([
            'sign' => $sign,
            'birth_date' => self::SIGN_DAY[$sign],
            'lang' => $lang,
        ], $lang);
        $sky = self::collect($window, self::signChart($sign));
        $categories = self::categories($window, $sky, self::SIGN_DAY[$sign], $lang);
        $voice = trim($named['name'] . '. ' . self::signForecast($sign, $lang));

        foreach ($categories as &$category) {
            if (($category['key'] ?? '') === 'general' && $voice !== '') {
                $category['text'] = trim($voice . "\n\n" . (string) ($category['text'] ?? ''));
            }
        }
        unset($category);

        $joined = [];

        foreach ($categories as $category) {
            $joined[] = $category['title'] . "\n\n" . $category['text'];
        }

        return [
            'version' => 4,
            'birth_date' => self::SIGN_DAY[$sign],
            'language' => $lang,
            'sign' => $sign,
            'sign_name' => $named['name'],
            'sign_glyph' => $named['glyph'],
            'sign_line' => $named['line'],
            'period' => $period,
            'period_name' => Texts::line('period_' . $period, $lang),
            'period_key' => $window['key'],
            'horoscope' => trim(implode("\n\n", $joined)),
            'categories' => $categories,
            'sky' => $sky,
            'note' => Library::lang(Library::load('sky')['note'] ?? [], $lang),
            'from_database' => false,
        ];
    }

    public static function storeAi(array $payload, array $sections, string $provider, string $model, array $titles = []): void
    {
        $joined = [];

        foreach ($payload['categories'] as &$category) {
            if (!is_array($category)) {
                continue;
            }

            $key = (string) ($category['key'] ?? '');

            if ($key !== '' && !empty($sections[$key])) {
                $category['text'] = $sections[$key];
            }

            if ($key !== '' && !empty($titles[$key])) {
                $category['title'] = $titles[$key];
            }

            $joined[] = (string) ($category['title'] ?? '') . "\n\n" . (string) ($category['text'] ?? '');
        }
        unset($category);

        $payload['version'] = 5;
        $payload['ai'] = true;
        $payload['provider'] = $provider;
        $payload['model'] = $model;
        $payload['horoscope'] = trim(implode("\n\n", $joined));
        unset($payload['ai_error'], $payload['ai_error_at']);
        self::put($payload);
    }

    public static function storeBank(array $payload, string $error): void
    {
        $existing = Store::forecastGet(sha1('sign|' . (string) $payload['sign']), (string) $payload['language'], (string) $payload['period_key']);

        if (is_array($existing) && (int) ($existing['version'] ?? 0) >= 5 && !empty($existing['ai'])) {
            return;
        }

        $payload['version'] = 4;
        $payload['ai'] = false;
        $payload['ai_error_at'] = time();
        $payload['ai_error'] = function_exists('mb_substr') ? mb_substr($error, 0, 180) : substr($error, 0, 180);
        self::put($payload);
    }

    private static function put(array $payload): void
    {
        Store::forecastPut(
            sha1('sign|' . (string) $payload['sign']),
            (string) $payload['language'],
            (string) $payload['period_key'],
            $payload
        );
    }
}
