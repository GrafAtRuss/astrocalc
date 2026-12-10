<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class AccessHelper
{
    public const PAID = [
        'natal.reading',
        'natal.asc',
        'natal.sun',
        'natal.moon',
        'natal.mercury',
        'natal.venus',
        'natal.mars',
        'natal.jupiter',
        'natal.saturn',
        'natal.uranus',
        'natal.neptune',
        'natal.pluto',
        'natal.health',
        'natal.links',
        'horoscope.long',
        'horoscope.general',
        'horoscope.love',
        'horoscope.work',
        'horoscope.health',
        'tarot.week',
        'zodiac.personal',
    ];

    private const TEXT = [
        'bad' => [
            'ru' => 'Код аккаунта RuStore: от 8 до 64 символов, латиница, цифры и знаки _ . : @ -',
            'uk' => 'Код облікового запису RuStore: від 8 до 64 символів, латиниця, цифри та знаки _ . : @ -',
            'be' => 'Код уліковага запісу RuStore: ад 8 да 64 знакаў, лацініца, лічбы і знакі _ . : @ -',
            'en' => 'RuStore account code: 8 to 64 characters, Latin letters, digits and the signs _ . : @ -',
        ],
        'natal' => [
            'ru' => 'Подразделы расшифровки закрыты. Администратор открывает каждый из них на странице доступа, по коду аккаунта RuStore.',
            'uk' => 'Підрозділи розшифровки закриті. Адміністратор відкриває кожен із них на сторінці доступу, за кодом облікового запису RuStore.',
            'be' => 'Падраздзелы расшыфроўкі закрытыя. Адміністратар адкрывае кожны з іх на старонцы доступу, па кодзе ўліковага запісу RuStore.',
            'en' => 'Parts of the reading are closed. An administrator opens each one on the access page, from the RuStore account code.',
        ],
        'forecast' => [
            'ru' => 'Подразделы гороскопа на неделю, месяц и год закрыты. Текст на день открыт.',
            'uk' => 'Підрозділи гороскопу на тиждень, місяць і рік закриті. Текст на день відкритий.',
            'be' => 'Падраздзелы гараскопа на тыдзень, месяц і год закрытыя. Тэкст на дзень адкрыты.',
            'en' => 'Parts of the week, month and year horoscope are closed. The daily text stays open.',
        ],
        'tarot' => [
            'ru' => 'Расклад на неделю открыт при полном доступе. Карта дня доступна и без него.',
            'uk' => 'Розклад на тиждень відкритий за повного доступу. Карта дня доступна і без нього.',
            'be' => 'Расклад на тыдзень адкрыты пры поўным доступе. Карта дня даступная і без яго.',
            'en' => 'The weekly spread opens with full access. The card of the day is available without it.',
        ],
    ];

    public static function code(string $raw): string
    {
        $clean = preg_replace('/[^A-Za-z0-9_.:@-]/', '', trim($raw)) ?? '';
        $length = strlen($clean);

        if ($length < 8 || $length > 64) {
            return '';
        }

        return $clean;
    }

    public static function register(array $data): array
    {
        $lang = LangHelper::normalize((string) ($data['lang'] ?? ''));
        $code = self::code((string) ($data['device_code'] ?? ''));

        if ($code === '') {
            return ['error' => self::text('bad', $lang)];
        }

        $row = Store::deviceUpsert(
            $code,
            self::clip((string) ($data['label'] ?? ''), 190),
            self::clip((string) ($data['platform'] ?? ''), 32),
            self::clip((string) ($data['app_version'] ?? ''), 32)
        );

        return self::withPromo(self::status($row));
    }

    public static function paidList(array $raw): string
    {
        $picked = [];

        foreach ($raw as $item) {
            $item = strtolower(trim((string) $item));

            if (in_array($item, self::PAID, true)) {
                $picked[$item] = $item;
            }
        }

        return implode(',', array_values($picked));
    }

    public static function catalog(): array
    {
        return [
            'COM_ASTROCALC_ACCESS_GROUP_NATAL' => [
                'natal.reading' => 'COM_ASTROCALC_ACCESS_SECTION_NATAL',
                'natal.asc' => 'COM_ASTROCALC_ACCESS_SECTION_ASC',
                'natal.sun' => 'COM_ASTROCALC_ACCESS_SECTION_SUN',
                'natal.moon' => 'COM_ASTROCALC_ACCESS_SECTION_MOON',
                'natal.mercury' => 'COM_ASTROCALC_ACCESS_SECTION_MERCURY',
                'natal.venus' => 'COM_ASTROCALC_ACCESS_SECTION_VENUS',
                'natal.mars' => 'COM_ASTROCALC_ACCESS_SECTION_MARS',
                'natal.jupiter' => 'COM_ASTROCALC_ACCESS_SECTION_JUPITER',
                'natal.saturn' => 'COM_ASTROCALC_ACCESS_SECTION_SATURN',
                'natal.uranus' => 'COM_ASTROCALC_ACCESS_SECTION_URANUS',
                'natal.neptune' => 'COM_ASTROCALC_ACCESS_SECTION_NEPTUNE',
                'natal.pluto' => 'COM_ASTROCALC_ACCESS_SECTION_PLUTO',
                'natal.health' => 'COM_ASTROCALC_ACCESS_SECTION_HEALTH',
                'natal.links' => 'COM_ASTROCALC_ACCESS_SECTION_LINKS',
            ],
            'COM_ASTROCALC_ACCESS_GROUP_HORO' => [
                'horoscope.long' => 'COM_ASTROCALC_ACCESS_SECTION_HORO',
                'horoscope.general' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_GENERAL',
                'horoscope.love' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_LOVE',
                'horoscope.work' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_WORK',
                'horoscope.health' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_HEALTH',
            ],
            'COM_ASTROCALC_ACCESS_GROUP_OTHER' => [
                'tarot.week' => 'COM_ASTROCALC_ACCESS_SECTION_TAROT',
                'zodiac.personal' => 'COM_ASTROCALC_ACCESS_SECTION_ZODIAC',
            ],
        ];
    }

    public static function present(array $payload, array $data, string $kind): array
    {
        $code = self::code((string) ($data['device_code'] ?? ''));
        $payload['promo'] = ParamsHelper::promo();

        if ($code === '') {
            return $payload;
        }

        $row = Store::deviceUpsert(
            $code,
            self::clip((string) ($data['label'] ?? ''), 190),
            self::clip((string) ($data['platform'] ?? ''), 32),
            self::clip((string) ($data['app_version'] ?? ''), 32)
        );
        $status = self::status($row);
        $payload['access'] = $status;

        if ($status['full_access'] || isset($payload['error'])) {
            return $payload;
        }

        $lang = LangHelper::normalize((string) ($data['lang'] ?? ($payload['language'] ?? '')));
        $open = static function (string $section) use ($status): bool {
            return in_array($section, $status['sections'], true);
        };

        if ($kind === 'natal') {
            $all = $open('natal.reading');
            $allowed = static function (string $key) use ($all, $open): bool {
                return $all || $open('natal.' . $key);
            };
            $any = $all;

            if (isset($payload['decoding']) && is_array($payload['decoding'])) {
                foreach ($payload['decoding'] as &$item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    if ($allowed((string) ($item['key'] ?? ''))) {
                        $any = true;
                        continue;
                    }

                    $item['text'] = '';
                    $item['locked'] = true;
                }
                unset($item);
            }

            if (isset($payload['ascendant']) && is_array($payload['ascendant']) && !$allowed('asc')) {
                unset($payload['ascendant']['description']);
            }

            if (isset($payload['planets']) && is_array($payload['planets'])) {
                foreach ($payload['planets'] as &$planet) {
                    if (is_array($planet) && !$allowed(strtolower((string) ($planet['body'] ?? '')))) {
                        unset($planet['description']);
                    }
                }
                unset($planet);
            }

            if (isset($payload['aspects']) && is_array($payload['aspects']) && !$allowed('links')) {
                foreach ($payload['aspects'] as &$aspect) {
                    if (is_array($aspect)) {
                        unset($aspect['text']);
                    }
                }
                unset($aspect);
            }

            $parts = [];

            foreach ($payload['decoding'] ?? [] as $item) {
                if (!is_array($item) || !empty($item['locked'])) {
                    continue;
                }

                $title = trim((string) ($item['title'] ?? ''));
                $text = trim((string) ($item['text'] ?? ''));

                if ($text === '') {
                    continue;
                }

                $parts[] = $title !== '' ? $title . "\n\n" . $text : $text;
            }

            if ($parts) {
                $payload['reading'] = implode("\n\n", $parts);
            } else {
                unset($payload['reading']);
                $payload['locked'] = true;
                $payload['lock'] = self::text('natal', $lang);
                $payload['locked_section'] = 'natal.reading';
            }

            if (!$any) {
                $payload['locked'] = true;
                $payload['lock'] = self::text('natal', $lang);
                $payload['locked_section'] = 'natal.reading';
            }
        }

        if ($kind === 'horoscope' && in_array((string) ($data['period'] ?? ''), ['week', 'month', 'year'], true) && !$open('horoscope.long')) {
            $any = false;

            if (isset($payload['categories']) && is_array($payload['categories'])) {
                foreach ($payload['categories'] as &$item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    if ($open('horoscope.' . (string) ($item['key'] ?? ''))) {
                        $any = true;
                        continue;
                    }

                    $item['text'] = '';
                    $item['locked'] = true;
                }
                unset($item);
            }

            if (!$any) {
                unset($payload['horoscope'], $payload['sky']);
                $payload['locked'] = true;
                $payload['lock'] = self::text('forecast', $lang);
                $payload['locked_section'] = 'horoscope.long';
            } else {
                unset($payload['sky']);
                $joined = [];

                foreach ($payload['categories'] ?? [] as $item) {
                    if (!is_array($item) || !empty($item['locked'])) {
                        continue;
                    }

                    $title = trim((string) ($item['title'] ?? ''));
                    $text = trim((string) ($item['text'] ?? ''));

                    if ($text === '') {
                        continue;
                    }

                    $joined[] = $title !== '' ? $title . "\n\n" . $text : $text;
                }

                $payload['horoscope'] = trim(implode("\n\n", $joined));
            }
        }

        if ($kind === 'tarot_week' && !$open('tarot.week')) {
            unset($payload['spread']);
            $payload['locked'] = true;
            $payload['lock'] = self::text('tarot', $lang);
            $payload['locked_section'] = 'tarot.week';
        }

        return $payload;
    }

    private static function withPromo(array $status): array
    {
        $status['promo'] = ParamsHelper::promo();

        return $status;
    }

    private static function status(array $row): array
    {
        $full = (int) ($row['full_access'] ?? 0) === 1;
        $sections = $full ? self::PAID : self::parseSections((string) ($row['sections'] ?? ''));

        return [
            'device_code' => (string) ($row['device_code'] ?? ''),
            'registered' => $row !== [],
            'full_access' => $full,
            'sections' => $sections,
            'ads' => !$full,
            'label' => (string) ($row['label'] ?? ''),
            'created' => (string) ($row['created'] ?? ''),
            'seen' => (string) ($row['seen'] ?? ''),
        ];
    }

    private static function parseSections(string $raw): array
    {
        $out = [];

        foreach (explode(',', $raw) as $item) {
            $item = strtolower(trim($item));

            if (in_array($item, self::PAID, true)) {
                $out[$item] = $item;
            }
        }

        return array_values($out);
    }

    private static function text(string $key, string $lang): string
    {
        $row = self::TEXT[$key] ?? [];

        return (string) ($row[$lang] ?? $row['ru'] ?? '');
    }

    private static function clip(string $value, int $max): string
    {
        $value = trim(strip_tags($value));

        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max);
        }

        return substr($value, 0, $max);
    }
}
