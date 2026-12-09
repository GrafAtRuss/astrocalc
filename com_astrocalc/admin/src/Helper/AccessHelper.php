<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class AccessHelper
{
    public const PAID = ['natal.reading', 'horoscope.long', 'tarot.week', 'zodiac.personal'];

    private const TEXT = [
        'bad' => [
            'ru' => 'Код аккаунта RuStore: от 8 до 64 символов, латиница, цифры и знаки _ . : @ -',
            'uk' => 'Код облікового запису RuStore: від 8 до 64 символів, латиниця, цифри та знаки _ . : @ -',
            'be' => 'Код уліковага запісу RuStore: ад 8 да 64 знакаў, лацініца, лічбы і знакі _ . : @ -',
            'en' => 'RuStore account code: 8 to 64 characters, Latin letters, digits and the signs _ . : @ -',
        ],
        'natal' => [
            'ru' => 'Расшифровка натальной карты открыта при полном доступе. Администратор выдаёт его по коду аккаунта RuStore, без покупки в магазине.',
            'uk' => 'Розшифровка натальної карти відкрита за повного доступу. Адміністратор видає його за кодом облікового запису RuStore, без покупки в крамниці.',
            'be' => 'Расшыфроўка натальнай карты адкрытая пры поўным доступе. Адміністратар выдае яго па кодзе ўліковага запісу RuStore, без пакупкі ў краме.',
            'en' => 'The natal reading opens with full access. An administrator grants it from the RuStore account code, without a store purchase.',
        ],
        'forecast' => [
            'ru' => 'Гороскоп на неделю, месяц и год открыт при полном доступе. Текст на день доступен и без него.',
            'uk' => 'Гороскоп на тиждень, місяць і рік відкритий за повного доступу. Текст на день доступний і без нього.',
            'be' => 'Гараскоп на тыдзень, месяц і год адкрыты пры поўным доступе. Тэкст на дзень даступны і без яго.',
            'en' => 'The horoscope for a week, a month and a year opens with full access. The daily text is available without it.',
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

        if ($kind === 'natal' && !$open('natal.reading')) {
            unset($payload['reading'], $payload['decoding'], $payload['aspects']);

            if (isset($payload['ascendant']) && is_array($payload['ascendant'])) {
                unset($payload['ascendant']['description']);
            }

            if (isset($payload['planets']) && is_array($payload['planets'])) {
                foreach ($payload['planets'] as &$planet) {
                    if (is_array($planet)) {
                        unset($planet['description']);
                    }
                }
                unset($planet);
            }

            $payload['locked'] = true;
            $payload['lock'] = self::text('natal', $lang);
            $payload['locked_section'] = 'natal.reading';
        }

        if ($kind === 'horoscope' && in_array((string) ($data['period'] ?? ''), ['week', 'month', 'year'], true) && !$open('horoscope.long')) {
            unset($payload['horoscope'], $payload['categories'], $payload['sky']);
            $payload['locked'] = true;
            $payload['lock'] = self::text('forecast', $lang);
            $payload['locked_section'] = 'horoscope.long';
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
