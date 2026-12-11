<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class AiWriter
{
    private const SIGNS = [
        'aries' => 'Aries', 'taurus' => 'Taurus', 'gemini' => 'Gemini', 'cancer' => 'Cancer',
        'leo' => 'Leo', 'virgo' => 'Virgo', 'libra' => 'Libra', 'scorpio' => 'Scorpio',
        'sagittarius' => 'Sagittarius', 'capricorn' => 'Capricorn', 'aquarius' => 'Aquarius', 'pisces' => 'Pisces',
    ];

    private const SYSTEM = 'You are an astrology editor. Use only the facts given. Do not invent planets, signs, degrees, houses, aspects or scores. Reply with one JSON object and no markdown.';

    public static function applyNatal(array $chart, string $spoken, array $identity): array
    {
        if (isset($chart['error']) || !AiCatalog::ready('natal')) {
            return $chart;
        }

        try {
            $data = AiCatalog::runtime();
            $choice = AiCatalog::choice('natal', $data);
            $key = Store::personKey($identity);
            $stored = Store::natalGet($key, $spoken);

            if (is_array($stored) && ($stored['provider'] ?? '') === $choice['provider'] && ($stored['model'] ?? '') === $choice['model']) {
                $sections = is_array($stored['sections'] ?? null) ? $stored['sections'] : [];

                if (self::complete($sections, ['general', 'love', 'work', 'health', 'background', 'links'])) {
                    return self::overlayNatal($chart, $sections, $spoken);
                }

                if ((int) ($stored['error_at'] ?? 0) > time() - 600) {
                    return $chart;
                }
            }

            if ($choice['provider'] === 'gigachat') {
                $listed = AiClient::gigachatModelIds($data);

                if (!empty($listed['ok']) && !in_array($choice['model'], $listed['ids'], true)) {
                    return $chart;
                }
            }

            $prompt = self::natalPrompt($chart, $spoken);
            $result = AiClient::complete($data, $choice['provider'], $choice['model'], self::SYSTEM, $prompt);
            $sections = $result['ok'] ? self::parse($result['text'], ['general', 'love', 'work', 'health', 'background', 'links']) : null;

            if ($sections === null) {
                if (!AiClient::isModelError((string) ($result['error'] ?? ''))) {
                    Store::natalPut($key, $spoken, [
                        'version' => 1,
                        'provider' => $choice['provider'],
                        'model' => $choice['model'],
                        'sections' => [],
                        'error_at' => time(),
                    ]);
                }

                return $chart;
            }

            Store::natalPut($key, $spoken, [
                'version' => 1,
                'provider' => $choice['provider'],
                'model' => $choice['model'],
                'sections' => $sections,
                'error_at' => 0,
            ]);

            return self::overlayNatal($chart, $sections, $spoken);
        } catch (\Throwable $e) {
            return $chart;
        }
    }

    public static function horoscopePrompt(array $payload, string $languageName): string
    {
        $scores = [];
        $titles = [];

        foreach ($payload['categories'] ?? [] as $category) {
            if (!is_array($category)) {
                continue;
            }

            $key = (string) ($category['key'] ?? '');
            $scores[] = $key . ' ' . (int) ($category['score'] ?? 0);
            $titles[] = $key . ': ' . (string) ($category['title'] ?? $key);
        }

        $facts = [];

        foreach ($payload['sky'] ?? [] as $hit) {
            if (!is_array($hit)) {
                continue;
            }

            $facts[] = (string) ($hit['transit'] ?? '') . ' ' . (string) ($hit['aspect'] ?? '') . ' ' . (string) ($hit['natal'] ?? '')
                . ', orb ' . (string) ($hit['orb'] ?? '') . ', days ' . (string) ($hit['days'] ?? '');
        }

        $sign = (string) ($payload['sign'] ?? '');
        $day = in_array((string) ($payload['period'] ?? ''), ['yesterday', 'today', 'tomorrow', 'day_after'], true);
        $ban = $day ? " For a day period do not use the words сегодня, сьогодні, сёння, today." : '';

        return "Write the horoscope prose in this language: " . $languageName . ".\n"
            . "Sign: " . $sign . " (" . (self::SIGNS[$sign] ?? $sign) . ", " . (string) ($payload['sign_name'] ?? '') . ").\n"
            . "Period: " . (string) ($payload['period'] ?? '') . " " . (string) ($payload['period_name'] ?? '') . " key " . (string) ($payload['period_key'] ?? '') . ".\n"
            . "Formula scores, do not change them: " . implode('; ', $scores) . ".\n"
            . "Section titles already chosen: " . implode('; ', $titles) . ".\n"
            . "Sky facts:\n" . ($facts ? implode("\n", $facts) : "none") . "\n"
            . "Return JSON with keys general, love, work, health. Each value is 2 to 4 sentences about this sign only.\n"
            . "Also include titles: an object with the same four keys and a short title in the target language.\n"
            . "Keep the mood of the score: low scores are tighter, high scores are easier. Do not print the score digits.\n"
            . "Do not invent aspects that are not in the list. If the list is empty, write a quiet period without new aspects."
            . $ban;
    }

    public static function parse(string $text, array $keys): ?array
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $json = json_decode(substr($text, $start, $end - $start + 1), true);

        if (!is_array($json)) {
            return null;
        }

        $out = [];

        foreach ($keys as $key) {
            $value = $json[$key] ?? '';

            if (is_array($value)) {
                $value = (string) ($value['text'] ?? '');
            }

            $value = self::prose((string) $value);

            if ($value === '') {
                return null;
            }

            $out[$key] = $value;
        }

        return $out;
    }

    public static function titles(string $text, array $keys): array
    {
        $text = trim($text);
        $text = preg_replace('/^```(?:json)?\s*/i', '', $text) ?? $text;
        $text = preg_replace('/\s*```$/', '', $text) ?? $text;
        $start = strpos($text, '{');
        $end = strrpos($text, '}');

        if ($start === false || $end === false || $end <= $start) {
            return [];
        }

        $json = json_decode(substr($text, $start, $end - $start + 1), true);
        $block = is_array($json) ? ($json['titles'] ?? []) : [];

        if (!is_array($block)) {
            return [];
        }

        $out = [];

        foreach ($keys as $key) {
            $value = self::prose((string) ($block[$key] ?? ''));

            if ($value !== '') {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    private static function natalPrompt(array $chart, string $spoken): string
    {
        $lines = [];
        $asc = is_array($chart['ascendant'] ?? null) ? $chart['ascendant'] : [];
        $lines[] = 'Ascendant: ' . (string) ($asc['sign_name'] ?? '') . ' ' . (string) ($asc['degree'] ?? '') . '°, house 1';

        foreach ($chart['planets'] ?? [] as $planet) {
            if (!is_array($planet)) {
                continue;
            }

            $lines[] = (string) ($planet['body'] ?? '') . ': ' . (string) ($planet['sign_name'] ?? '') . ' '
                . (string) ($planet['degree'] ?? '') . '°, house ' . (string) ($planet['house'] ?? '');
        }

        $links = [];

        foreach ($chart['aspects'] ?? [] as $link) {
            if (!is_array($link)) {
                continue;
            }

            $links[] = (string) ($link['a'] ?? '') . ' ' . (string) ($link['aspect'] ?? '') . ' ' . (string) ($link['b'] ?? '')
                . ', orb ' . (string) ($link['orb'] ?? '');
        }

        return "Write the natal reading in this language: " . LangHelper::languageName($spoken) . ".\n"
            . implode("\n", $lines) . "\n"
            . "Aspects:\n" . ($links ? implode("\n", $links) : "none") . "\n"
            . "Return JSON with keys general, love, work, health, background, links.\n"
            . "general uses the ascendant, Sun and Moon. love uses Venus and Mars. work uses Mercury, Jupiter and Saturn.\n"
            . "health uses the ascendant, Moon and Mars and house 6 when a planet is there. background uses Uranus, Neptune and Pluto. links uses the aspects above.\n"
            . "Each value is 2 to 4 sentences. Do not change signs, degrees, houses or aspects. Do not add planets. No markdown.";
    }

    private static function overlayNatal(array $chart, array $sections, string $spoken): array
    {
        $reading = [];

        foreach ($chart['decoding'] ?? [] as &$item) {
            if (!is_array($item)) {
                continue;
            }

            $key = (string) ($item['key'] ?? '');

            if ($key !== '' && !empty($sections[$key])) {
                $item['text'] = $sections[$key];
            }

            $title = trim((string) ($item['title'] ?? ''));
            $text = trim((string) ($item['text'] ?? ''));
            $reading[] = $title !== '' ? $title . "\n\n" . $text : $text;
        }
        unset($item);

        $chart['decoding'] = $chart['decoding'] ?? [];
        $chart['reading'] = trim(implode("\n\n", array_filter($reading)));
        $chart['language'] = $spoken;
        $chart['ai'] = true;

        return $chart;
    }

    private static function complete(array $sections, array $keys): bool
    {
        foreach ($keys as $key) {
            if (trim((string) ($sections[$key] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    private static function prose(string $text): string
    {
        $text = trim(strip_tags($text));
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;
        $text = trim($text);

        if ($text === '') {
            return '';
        }

        return function_exists('mb_substr') ? mb_substr($text, 0, 1800) : substr($text, 0, 1800);
    }
}
