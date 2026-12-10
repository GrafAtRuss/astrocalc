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
        'natal.houses',
        'natal.wheel',
        'character.cells',
        'character.lines',
        'horoscope.long',
        'horoscope.general',
        'horoscope.love',
        'horoscope.work',
        'horoscope.health',
        'horoscope.sign',
        'bio.cycles',
        'tarot.day',
        'tarot.week',
        'zodiac.personal',
    ];

    public const GATE_DEFAULT = [
        'natal.wheel' => '0',
        'natal.reading' => '1',
        'natal.asc' => '1',
        'natal.sun' => '1',
        'natal.moon' => '1',
        'natal.mercury' => '1',
        'natal.venus' => '1',
        'natal.mars' => '1',
        'natal.jupiter' => '1',
        'natal.saturn' => '1',
        'natal.uranus' => '1',
        'natal.neptune' => '1',
        'natal.pluto' => '1',
        'natal.houses' => '1',
        'natal.health' => '1',
        'natal.links' => '1',
        'character.cells' => '0',
        'character.lines' => '0',
        'horoscope.sign' => '1',
        'horoscope.general' => '0',
        'horoscope.love' => '0',
        'horoscope.work' => '0',
        'horoscope.health' => '0',
        'horoscope.long' => '1',
        'bio.cycles' => '0',
        'tarot.day' => '0',
        'tarot.week' => '1',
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
        'part' => [
            'ru' => 'Этот подраздел закрыт. Его включает администратор: сначала в настройках компонента, затем галочкой у кода на странице доступа.',
            'uk' => 'Цей підрозділ закритий. Його вмикає адміністратор: спершу в налаштуваннях компонента, потім позначкою біля коду на сторінці доступу.',
            'be' => 'Гэты падраздзел закрыты. Яго ўключае адміністратар: спачатку ў наладах кампанента, потым пазнакай ля кода на старонцы доступу.',
            'en' => 'This part is closed. An administrator turns it on in the component options, then with a tick next to the code on the access page.',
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

    public static function gateParam(string $key): string
    {
        return 'gate_' . str_replace('.', '_', $key);
    }

    public static function gated(string $key): bool
    {
        if ($key === 'zodiac.personal') {
            $key = 'horoscope.sign';
        }

        $default = self::GATE_DEFAULT[$key] ?? '1';

        return ParamsHelper::get(self::gateParam($key), $default) === '1';
    }

    public static function allows(string $key, array $status): bool
    {
        if (!empty($status['full_access'])) {
            return true;
        }

        if ($key === 'zodiac.personal') {
            $key = 'horoscope.sign';
        }

        $bundleOpen = str_starts_with($key, 'natal.')
            && !in_array($key, ['natal.wheel', 'natal.reading'], true)
            && !self::gated('natal.reading');

        if ($bundleOpen || !self::gated($key)) {
            return true;
        }

        $sections = $status['sections'] ?? [];

        if (in_array($key, $sections, true) || ($key === 'horoscope.sign' && in_array('zodiac.personal', $sections, true))) {
            return true;
        }

        if (str_starts_with($key, 'natal.') && !in_array($key, ['natal.wheel', 'natal.reading'], true) && in_array('natal.reading', $sections, true)) {
            return true;
        }

        return false;
    }

    public static function gateList(): array
    {
        $out = [];

        foreach (array_keys(self::GATE_DEFAULT) as $key) {
            if (self::gated($key)) {
                $out[] = $key;
            }
        }

        return $out;
    }

    public static function catalog(): array
    {
        return [
            'COM_ASTROCALC_ACCESS_GROUP_NATAL' => [
                'natal.wheel' => 'COM_ASTROCALC_ACCESS_SECTION_WHEEL',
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
                'natal.houses' => 'COM_ASTROCALC_ACCESS_SECTION_HOUSES',
                'natal.health' => 'COM_ASTROCALC_ACCESS_SECTION_HEALTH',
                'natal.links' => 'COM_ASTROCALC_ACCESS_SECTION_LINKS',
            ],
            'COM_ASTROCALC_ACCESS_GROUP_CHAR' => [
                'character.cells' => 'COM_ASTROCALC_ACCESS_SECTION_CELLS',
                'character.lines' => 'COM_ASTROCALC_ACCESS_SECTION_LINES',
            ],
            'COM_ASTROCALC_ACCESS_GROUP_HORO' => [
                'horoscope.sign' => 'COM_ASTROCALC_ACCESS_SECTION_SIGN',
                'horoscope.general' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_GENERAL',
                'horoscope.love' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_LOVE',
                'horoscope.work' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_WORK',
                'horoscope.health' => 'COM_ASTROCALC_ACCESS_SECTION_HORO_HEALTH',
                'horoscope.long' => 'COM_ASTROCALC_ACCESS_SECTION_HORO',
            ],
            'COM_ASTROCALC_ACCESS_GROUP_OTHER' => [
                'bio.cycles' => 'COM_ASTROCALC_ACCESS_SECTION_BIO',
                'tarot.day' => 'COM_ASTROCALC_ACCESS_SECTION_TAROT_DAY',
                'tarot.week' => 'COM_ASTROCALC_ACCESS_SECTION_TAROT',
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
            return self::allows($section, $status);
        };

        if ($kind === 'natal') {
            $allowed = static function (string $key) use ($status): bool {
                return self::allows('natal.' . $key, $status);
            };
            $any = false;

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

        if ($kind === 'horoscope' && isset($payload['categories']) && is_array($payload['categories'])) {
            $long = in_array((string) ($data['period'] ?? ''), ['week', 'month', 'year'], true);
            $longClosed = $long && !$open('horoscope.long');
            $any = false;

            foreach ($payload['categories'] as &$item) {
                if (!is_array($item)) {
                    continue;
                }

                if (!$longClosed && $open('horoscope.' . (string) ($item['key'] ?? ''))) {
                    $any = true;
                    continue;
                }

                $item['text'] = '';
                $item['locked'] = true;
            }
            unset($item);

            if (!$open('horoscope.sign')) {
                $payload['sign_line'] = '';
                $payload['sign_locked'] = true;
            }

            $joined = [];

            foreach ($payload['categories'] as $item) {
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

            if (!$any) {
                unset($payload['sky']);
                $payload['locked'] = true;
                $payload['lock'] = self::text('forecast', $lang);
                $payload['locked_section'] = $long ? 'horoscope.long' : 'horoscope.general';
            }
        }

        if ($kind === 'psychomatrix') {
            foreach (['qualities' => 'character.cells', 'traits' => 'character.lines'] as $field => $section) {
                if ($open($section) || !isset($payload[$field]) || !is_array($payload[$field])) {
                    continue;
                }

                foreach ($payload[$field] as &$item) {
                    if (is_array($item)) {
                        $item['description'] = '';
                        $item['locked'] = true;
                    }
                }
                unset($item);
            }
        }

        if ($kind === 'biorhythm' && !$open('bio.cycles')) {
            $payload['summary'] = '';

            if (isset($payload['cycles']) && is_array($payload['cycles'])) {
                foreach ($payload['cycles'] as &$cycle) {
                    if (is_array($cycle)) {
                        $cycle['description'] = '';
                        $cycle['locked'] = true;
                    }
                }
                unset($cycle);
            }

            $payload['locked'] = true;
            $payload['lock'] = self::text('part', $lang);
            $payload['locked_section'] = 'bio.cycles';
        }

        if ($kind === 'tarot_day' && !$open('tarot.day') && isset($payload['card']) && is_array($payload['card'])) {
            $payload['card']['description'] = '';
            $payload['card']['locked'] = true;
            $payload['locked'] = true;
            $payload['lock'] = self::text('tarot', $lang);
            $payload['locked_section'] = 'tarot.day';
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
            'gates' => self::gateList(),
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
