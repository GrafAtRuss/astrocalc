<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class TarotHelper
{
    private const POSITIONS = ['atmosphere', 'work', 'relations', 'obstacle', 'advice', 'surprise', 'outcome'];

    public static function daily(int $accountId, string $userKey, string $timezone, string $lang): array
    {
        return self::draw($accountId, $userKey, $timezone, $lang, 'day');
    }

    public static function weekly(int $accountId, string $userKey, string $timezone, string $lang): array
    {
        return self::draw($accountId, $userKey, $timezone, $lang, 'week');
    }

    public static function userKey(string $value): string
    {
        $value = preg_replace('/[^A-Za-z0-9_.:@-]/', '', $value) ?? '';

        return substr($value, 0, 64);
    }

    private static function draw(int $accountId, string $userKey, string $timezone, string $lang, string $kind): array
    {
        $lang = LangHelper::normalize($lang);

        try {
            $tz = new \DateTimeZone($timezone !== '' ? $timezone : 'UTC');
        } catch (\Throwable $e) {
            return ['error' => Texts::line('invalid_datetime', $lang)];
        }

        $now = new \DateTime('now', $tz);
        $periodKey = $kind === 'week' ? $now->format('o-\WW') : $now->format('Y-m-d');
        $cards = Store::tarotGet($accountId, $userKey, $kind, $periodKey);
        $fromDatabase = is_array($cards);

        if (!$fromDatabase) {
            $cards = $kind === 'week' ? self::spread() : [self::oneCard()];
            Store::tarotPut($accountId, $userKey, $kind, $periodKey, $cards);
            $again = Store::tarotGet($accountId, $userKey, $kind, $periodKey);

            if (is_array($again)) {
                $cards = $again;
            }
        }

        $rendered = [];

        foreach ($cards as $index => $card) {
            $rendered[] = self::present($card, $lang, $kind === 'week' ? self::POSITIONS[$index] : '');
        }

        $result = [
            'language' => $lang,
            'user_key' => $userKey,
            'from_database' => $fromDatabase,
            'timezone' => $timezone !== '' ? $timezone : 'UTC',
        ];

        if ($kind === 'day') {
            $result['kind'] = 'day';
            $result['date'] = $periodKey;
            $result['card'] = $rendered[0];

            return $result;
        }

        $monday = (clone $now)->modify('-' . ((int) $now->format('N') - 1) . ' day');
        $sunday = (clone $monday)->modify('+6 day');
        $result['kind'] = 'week';
        $result['week'] = $periodKey;
        $result['from'] = $monday->format('Y-m-d');
        $result['to'] = $sunday->format('Y-m-d');
        $result['spread'] = $rendered;

        return $result;
    }

    private static function oneCard(): array
    {
        $ids = array_keys(Library::load('tarot')['cards'] ?? []);
        $id = $ids[random_int(0, max(0, count($ids) - 1))] ?? 'major_00';

        return ['id' => $id, 'reversed' => random_int(0, 1) === 1];
    }

    private static function spread(): array
    {
        $ids = array_keys(Library::load('tarot')['cards'] ?? []);

        for ($i = count($ids) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        }

        $cards = [];

        foreach (array_slice($ids, 0, 7) as $id) {
            $cards[] = ['id' => $id, 'reversed' => random_int(0, 1) === 1];
        }

        return $cards;
    }

    private static function present(array $card, string $lang, string $position): array
    {
        $bank = Library::load('tarot')['cards'][$card['id']] ?? [];
        $reversed = !empty($card['reversed']);
        $row = [
            'id' => (string) ($card['id'] ?? ''),
            'name' => Library::lang($bank['name'] ?? [], $lang),
            'reversed' => $reversed,
            'orientation' => Library::lang(Library::load('tarot')[$reversed ? 'reversed_label' : 'upright_label'] ?? [], $lang),
            'description' => Library::lang($bank[$reversed ? 'reversed' : 'upright'] ?? [], $lang),
        ];

        if ($position !== '') {
            $row['position'] = $position;
            $row['position_name'] = Library::lang(Library::load('tarot')['positions'][$position] ?? [], $lang);
        }

        return $row;
    }
}
