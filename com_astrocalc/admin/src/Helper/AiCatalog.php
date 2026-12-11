<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class AiCatalog
{
    public const PROVIDERS = ['gigachat', 'yandex'];

    public static function models(string $provider): array
    {
        if ($provider === 'yandex') {
            return [
                'yandexgpt-lite' => 'COM_ASTROCALC_AI_MODEL_YA_LITE',
                'yandexgpt' => 'COM_ASTROCALC_AI_MODEL_YA_PRO',
            ];
        }

        return [
            'GigaChat-2' => 'COM_ASTROCALC_AI_MODEL_LITE',
            'GigaChat' => 'COM_ASTROCALC_AI_MODEL_LITE_LEGACY',
            'GigaChat-3-Ultra' => 'COM_ASTROCALC_AI_MODEL_ULTRA',
            'GigaChat-2-Pro' => 'COM_ASTROCALC_AI_MODEL_PRO',
            'GigaChat-2-Max' => 'COM_ASTROCALC_AI_MODEL_MAX',
            'GigaChat-3-Lightning' => 'COM_ASTROCALC_AI_MODEL_LIGHTNING',
            'GigaChat-3-Pro' => 'COM_ASTROCALC_AI_MODEL_PRO3',
        ];
    }

    public static function scopes(): array
    {
        return [
            'GIGACHAT_API_PERS' => 'COM_ASTROCALC_AI_SCOPE_PERS',
            'GIGACHAT_API_B2B' => 'COM_ASTROCALC_AI_SCOPE_B2B',
            'GIGACHAT_API_CORP' => 'COM_ASTROCALC_AI_SCOPE_CORP',
        ];
    }

    public static function validModel(string $provider, string $model): string
    {
        $models = self::models($provider);

        if (isset($models[$model])) {
            return $model;
        }

        if ($provider === 'gigachat' && preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,63}$/', $model)) {
            return $model;
        }

        return (string) array_key_first($models);
    }

    public static function runtime(array $overrides = []): array
    {
        $data = ParamsHelper::all();

        foreach ($overrides as $key => $value) {
            if (is_scalar($value)) {
                $data[$key] = trim((string) $value);
            }
        }

        if (!in_array($data['ai_gigachat_scope'] ?? '', array_keys(self::scopes()), true)) {
            $data['ai_gigachat_scope'] = 'GIGACHAT_API_PERS';
        }

        $data['ai_gigachat_verify'] = ($data['ai_gigachat_verify'] ?? '1') === '0' ? '0' : '1';
        $data['ai_enabled'] = ($data['ai_enabled'] ?? '0') === '1' ? '1' : '0';
        $data['ai_concurrency'] = (string) max(1, min(8, (int) ($data['ai_concurrency'] ?? 2)));
        $data['ai_yandex_folder'] = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($data['ai_yandex_folder'] ?? '')), 0, 64);

        foreach (['natal', 'horoscope'] as $section) {
            $provider = (string) ($data['ai_' . $section . '_provider'] ?? 'gigachat');

            if (!in_array($provider, self::PROVIDERS, true)) {
                $provider = 'gigachat';
            }

            $data['ai_' . $section . '_provider'] = $provider;
            $data['ai_' . $section . '_model'] = self::validModel($provider, (string) ($data['ai_' . $section . '_model'] ?? ''));
        }

        return $data;
    }

    public static function choice(string $section, ?array $data = null): array
    {
        $data = $data ?? self::runtime();
        $provider = (string) ($data['ai_' . $section . '_provider'] ?? 'gigachat');

        return [
            'provider' => $provider,
            'model' => self::validModel($provider, (string) ($data['ai_' . $section . '_model'] ?? '')),
        ];
    }

    public static function ready(string $section, ?array $data = null): bool
    {
        $data = $data ?? self::runtime();

        if (($data['ai_enabled'] ?? '0') !== '1') {
            return false;
        }

        $choice = self::choice($section, $data);

        return self::hasCredentials($choice['provider'], $data);
    }

    public static function hasCredentials(string $provider, array $data): bool
    {
        if ($provider === 'yandex') {
            return trim((string) ($data['ai_yandex_key'] ?? '')) !== '' && trim((string) ($data['ai_yandex_folder'] ?? '')) !== '';
        }

        return trim((string) ($data['ai_gigachat_key'] ?? '')) !== '';
    }
}
