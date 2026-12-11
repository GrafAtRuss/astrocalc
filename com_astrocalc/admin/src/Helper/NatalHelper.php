<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class NatalHelper
{
    public static function calculate(string $birthDate, string $birthTime, float $latitude, float $longitude, string $timezone, string $lang): array
    {
        $spoken = LangHelper::requestCode($lang);
        $lang = LangHelper::normalize($spoken);

        try {
            $dt = new \DateTime($birthDate . ' ' . $birthTime, new \DateTimeZone($timezone));
            $dt->setTimezone(new \DateTimeZone('UTC'));
        } catch (\Throwable $e) {
            return ['error' => Texts::line('invalid_datetime', $lang)];
        }

        $jd = self::julianDay($dt);
        $asc = self::ascendant($jd, $longitude, $lang);
        $planets = self::planets($jd, $lang);
        $chart = Library::load('chart');
        $houseWord = Library::lang($chart['titles']['house_word'] ?? [], $lang);
        $ascIndex = ((int) floor((float) $asc['longitude'] / 30.0)) % 12;
        $asc['house'] = 1;
        $asc['house_name'] = '1 ' . $houseWord;
        $ascText = Library::natal('asc', $asc['sign'], $lang);
        $ascHouse = Library::lang($chart['houses']['1'] ?? [], $lang);
        $asc['description'] = trim($ascText . "\n\n" . $asc['house_name'] . '. ' . $ascHouse);
        unset($asc['note']);

        foreach ($planets as &$planet) {
            $signIndex = ((int) floor((float) $planet['longitude'] / 30.0)) % 12;
            $house = (($signIndex - $ascIndex + 12) % 12) + 1;
            $planet['house'] = $house;
            $planet['house_name'] = $house . ' ' . $houseWord;
            $signText = Library::natal(strtolower($planet['body']), $planet['sign'], $lang);
            $houseText = Library::lang($chart['houses'][(string) $house] ?? [], $lang);
            $planet['description'] = trim($signText . "\n\n" . $planet['house_name'] . '. ' . $houseText);
        }
        unset($planet);

        $lons = ['asc' => (float) $asc['longitude']];

        foreach ($planets as $planet) {
            $lons[strtolower($planet['body'])] = (float) $planet['longitude'];
        }

        $links = self::natalLinks($lons, $lang);
        $decoding = self::decoding($asc, $planets, $links, $lang);
        $reading = [];
        $reading[] = Library::lang($chart['titles']['decoding'] ?? [], $lang);

        foreach ($decoding as $section) {
            $title = trim((string) ($section['title'] ?? ''));
            $text = trim((string) ($section['text'] ?? ''));
            $reading[] = $title !== '' ? $title . "\n\n" . $text : $text;
        }

        $result = [
            'birth_date' => $birthDate,
            'birth_time' => $birthTime,
            'timezone' => $timezone,
            'birth_utc' => $dt->format('Y-m-d H:i:s'),
            'julian_day' => round($jd, 5),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'language' => $lang,
            'ascendant' => $asc,
            'planets' => $planets,
            'aspects' => $links,
            'decoding' => $decoding,
            'reading' => trim(implode("\n\n", array_filter($reading))),
            'note' => Texts::line('natal_note', $lang),
        ];

        $result = AiWriter::applyNatal($result, $spoken, [
            'birth_date' => $birthDate,
            'birth_time' => $birthTime,
            'timezone' => $timezone,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
        $result['language'] = $spoken;

        return $result;
    }

    public static function longitudes(\DateTime $dt): array
    {
        $utc = clone $dt;
        $utc->setTimezone(new \DateTimeZone('UTC'));

        return self::longitudesFromJd(self::julianDay($utc));
    }

    public static function longitudesFromJd(float $jd): array
    {
        $t = ($jd - 2451545.0) / 36525.0;
        $elements = [
            'sun' => 280.46646 + 36000.76983 * $t,
            'moon' => 218.3165 + 481267.8813 * $t,
            'mercury' => 252.2509 + 149472.6746 * $t,
            'venus' => 181.9798 + 58517.8157 * $t,
            'mars' => 355.4330 + 19140.2993 * $t,
            'jupiter' => 34.3515 + 3034.9057 * $t,
            'saturn' => 50.0774 + 1222.1138 * $t,
            'uranus' => 314.0550 + 428.4670 * $t,
            'neptune' => 304.3487 + 218.4862 * $t,
            'pluto' => 238.9290 + 145.2078 * $t,
        ];
        $out = [];

        foreach ($elements as $name => $raw) {
            $lon = fmod($raw, 360.0);
            if ($lon < 0) {
                $lon += 360.0;
            }
            $out[$name] = $lon;
        }

        return $out;
    }

    public static function ascendantLongitude(float $jd, float $longitude): float
    {
        $t = ($jd - 2451545.0) / 36525.0;
        $gmst = 280.46061837 + 360.98564736629 * ($jd - 2451545.0) + 0.000387933 * $t * $t;
        $lst = fmod($gmst + $longitude, 360.0);
        if ($lst < 0) {
            $lst += 360.0;
        }
        $lon = fmod($lst + 90.0, 360.0);

        return $lon < 0 ? $lon + 360.0 : $lon;
    }

    private static function julianDay(\DateTime $dt): float
    {
        $y = (int) $dt->format('Y');
        $m = (int) $dt->format('n');
        $d = (int) $dt->format('j')
            + ((int) $dt->format('G') / 24)
            + ((int) $dt->format('i') / 1440)
            + ((int) $dt->format('s') / 86400);

        if ($m <= 2) {
            $y--;
            $m += 12;
        }

        $a = (int) floor($y / 100);
        $b = 2 - $a + (int) floor($a / 4);

        return floor(365.25 * ($y + 4716)) + floor(30.6001 * ($m + 1)) + $d + $b - 1524.5;
    }

    private static function planets(float $jd, string $lang): array
    {
        $out = [];

        foreach (self::longitudesFromJd($jd) as $name => $lon) {
            $sign = Texts::signFromLongitude($lon, $lang);
            $out[] = [
                'body' => ucfirst($name),
                'body_name' => Texts::line('body_' . $name, $lang),
                'longitude' => round($lon, 2),
                'sign' => $sign['key'],
                'sign_name' => $sign['name'],
                'degree' => round(fmod($lon, 30.0), 2),
            ];
        }

        return $out;
    }

    private static function ascendant(float $jd, float $longitude, string $lang): array
    {
        $lon = self::ascendantLongitude($jd, $longitude);
        $sign = Texts::signFromLongitude($lon, $lang);

        return [
            'longitude' => round($lon, 2),
            'sign' => $sign['key'],
            'sign_name' => $sign['name'],
            'degree' => round(fmod($lon, 30.0), 2),
        ];
    }

    private static function natalLinks(array $lons, string $lang): array
    {
        $chart = Library::load('chart');
        $angles = ['conjunction' => 0.0, 'sextile' => 60.0, 'square' => 90.0, 'trine' => 120.0, 'opposition' => 180.0];
        $limits = ['conjunction' => 8.0, 'opposition' => 8.0, 'trine' => 6.0, 'square' => 6.0, 'sextile' => 4.0];
        $names = array_keys($lons);
        $hits = [];

        for ($i = 0, $total = count($names); $i < $total; $i++) {
            for ($j = $i + 1; $j < $total; $j++) {
                $delta = abs($lons[$names[$i]] - $lons[$names[$j]]);
                $delta = fmod($delta, 360.0);

                if ($delta > 180) {
                    $delta = 360 - $delta;
                }

                $best = null;

                foreach ($angles as $aspect => $angle) {
                    $orb = abs($delta - $angle);

                    if ($orb > $limits[$aspect]) {
                        continue;
                    }

                    if ($best === null || $orb < $best['orb']) {
                        $best = ['aspect' => $aspect, 'orb' => $orb];
                    }
                }

                if ($best === null) {
                    continue;
                }

                $a = $names[$i];
                $b = $names[$j];
                $tone = in_array($best['aspect'], ['square', 'opposition'], true) ? 'hard' : ($best['aspect'] === 'conjunction' ? 'join' : 'soft');
                $left = $a === 'asc' ? Library::lang(Library::load('sky')['asc_name'] ?? [], $lang) : Texts::line('body_' . $a, $lang);
                $right = $b === 'asc' ? Library::lang(Library::load('sky')['asc_name'] ?? [], $lang) : Texts::line('body_' . $b, $lang);
                $phrase = Library::lang($chart['aspects'][$best['aspect']] ?? [], $lang);
                $one = Library::lang($chart['links'][$a][$tone] ?? [], $lang);
                $two = Library::lang($chart['links'][$b][$tone] ?? [], $lang);
                $hits[] = [
                    'a' => $a,
                    'b' => $b,
                    'aspect' => $best['aspect'],
                    'orb' => round($best['orb'], 2),
                    'text' => trim($left . ' ' . $phrase . ' ' . $right . '. ' . $one . ' ' . $two),
                ];
            }
        }

        usort($hits, static function ($left, $right) {
            return $left['orb'] <=> $right['orb'];
        });

        return array_slice($hits, 0, 4);
    }

    private static function decoding(array $asc, array $planets, array $links, string $lang): array
    {
        $chart = Library::load('chart');
        $by = [];

        foreach ($planets as $planet) {
            $by[strtolower((string) ($planet['body'] ?? ''))] = $planet;
        }

        $place = static function (string $key) use ($asc, $by, $lang): string {
            if ($key === 'asc') {
                $label = Library::lang(Library::load('sky')['asc_name'] ?? [], $lang);
                $name = $label !== '' ? $label : 'Asc';

                return $name . ': ' . (string) ($asc['sign_name'] ?? '') . '. ' . (string) ($asc['description'] ?? '');
            }

            $planet = $by[$key] ?? null;

            if (!is_array($planet)) {
                return '';
            }

            return (string) ($planet['body_name'] ?? '') . ': ' . (string) ($planet['sign_name'] ?? '') . '. ' . (string) ($planet['description'] ?? '');
        };
        $join = static function (array $keys) use ($place): string {
            $parts = [];

            foreach ($keys as $key) {
                $line = trim($place($key));

                if ($line !== '') {
                    $parts[] = $line;
                }
            }

            return implode("\n\n", $parts);
        };
        $health = [Library::lang($chart['titles']['health_lead'] ?? [], $lang)];
        $seen = [];

        foreach ([$asc['sign'] ?? '', $by['moon']['sign'] ?? '', $by['mars']['sign'] ?? ''] as $sign) {
            if ($sign === '' || isset($seen[$sign])) {
                continue;
            }

            $seen[$sign] = true;
            $line = Library::lang($chart['health'][$sign] ?? [], $lang);

            if ($line !== '') {
                $health[] = $line;
            }
        }

        $sixth = [];

        foreach ($planets as $planet) {
            if ((int) ($planet['house'] ?? 0) === 6 && !empty($planet['body_name'])) {
                $sixth[] = $planet['body_name'];
            }
        }

        if ($sixth) {
            $health[] = implode(', ', $sixth) . '. ' . Library::lang($chart['houses']['6'] ?? [], $lang);
        }

        $linkText = [];

        foreach ($links as $link) {
            $line = trim((string) ($link['text'] ?? ''));

            if ($line !== '') {
                $linkText[] = $line;
            }
        }

        if (!$linkText) {
            $linkText[] = Library::lang($chart['titles']['links_quiet'] ?? [], $lang);
        }

        $sections = [
            ['general', $join(['asc', 'sun', 'moon'])],
            ['love', $join(['venus', 'mars'])],
            ['work', $join(['mercury', 'jupiter', 'saturn'])],
            ['health', trim(implode("\n\n", array_filter($health)))],
            ['background', $join(['uranus', 'neptune', 'pluto'])],
            ['links', trim(implode("\n\n", array_filter($linkText)))],
        ];
        $out = [];

        foreach ($sections as [$key, $text]) {
            $text = trim((string) $text);

            if ($text === '') {
                continue;
            }

            $out[] = [
                'key' => $key,
                'title' => Library::lang($chart['titles'][$key] ?? [], $lang),
                'text' => $text,
            ];
        }

        return $out;
    }
}
