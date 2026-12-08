<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class NatalHelper
{
    public static function calculate(string $birthDate, string $birthTime, float $latitude, float $longitude, string $timezone, string $lang): array
    {
        $lang = LangHelper::normalize($lang);

        try {
            $dt = new \DateTime($birthDate . ' ' . $birthTime, new \DateTimeZone($timezone));
            $dt->setTimezone(new \DateTimeZone('UTC'));
        } catch (\Throwable $e) {
            return ['error' => Texts::line('invalid_datetime', $lang)];
        }

        $jd = self::julianDay($dt);
        $asc = self::ascendant($jd, $longitude, $lang);
        $planets = self::planets($jd, $lang);
        $reading = [];
        $ascText = Library::natal('asc', $asc['sign'], $lang);
        $asc['description'] = $ascText;
        $ascLabel = Library::lang(Library::load('sky')['asc_name'] ?? [], $lang);

        if ($ascText !== '') {
            $reading[] = ($ascLabel !== '' ? $ascLabel : 'Asc') . ': ' . $asc['sign_name'] . '. ' . $ascText;
        }

        foreach ($planets as &$planet) {
            $text = Library::natal(strtolower($planet['body']), $planet['sign'], $lang);
            $planet['description'] = $text;

            if ($text !== '') {
                $reading[] = $planet['body_name'] . ': ' . $planet['sign_name'] . '. ' . $text;
            }
        }
        unset($planet);

        return [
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
            'reading' => implode("\n\n", $reading),
            'note' => Texts::line('natal_note', $lang),
        ];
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
            'note' => Texts::line('asc_note', $lang),
        ];
    }
}
