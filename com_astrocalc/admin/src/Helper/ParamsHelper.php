<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class ParamsHelper
{
    public const VERSION = '1.8.3';

    public const KEYS = [
        'default_lang',
        'use_approximation',
        'update_url',
        'ads_enabled',
        'ads_network',
        'ads_block_id',
        'ads_note',
        'ads_context',
        'ads_transition',
        'ads_page_natal',
        'ads_page_character',
        'ads_page_horoscope',
        'ads_page_bio',
        'ads_page_tarot',
        'ads_page_zodiac',
        'ads_page_profile',
        'rustore_enabled',
        'rustore_app_id',
        'rustore_package',
        'rustore_company_id',
        'rustore_public_key',
        'rustore_products',
        'rustore_deeplink',
        'ai_enabled',
        'ai_gigachat_key',
        'ai_gigachat_scope',
        'ai_gigachat_verify',
        'ai_yandex_key',
        'ai_yandex_folder',
        'ai_natal_provider',
        'ai_natal_model',
        'ai_horoscope_provider',
        'ai_horoscope_model',
        'ai_concurrency',
        'ai_cron_secret',
    ];

    public static function all(): array
    {
        $params = ComponentHelper::getParams('com_astrocalc');
        $data = [];

        foreach (self::known() as $key) {
            $data[$key] = (string) $params->get($key, self::defaults()[$key] ?? '');
        }

        return $data;
    }

    public static function get(string $key, string $default = ''): string
    {
        $params = ComponentHelper::getParams('com_astrocalc');

        return (string) $params->get($key, self::defaults()[$key] ?? $default);
    }

    private static function known(): array
    {
        return array_merge(self::KEYS, self::gateNames());
    }

    private static function gateNames(): array
    {
        $names = [];

        foreach (array_keys(AccessHelper::GATE_DEFAULT) as $key) {
            $names[] = AccessHelper::gateParam($key);
        }

        return $names;
    }

    public static function defaults(): array
    {
        $base = [
            'default_lang' => 'ru',
            'use_approximation' => '1',
            'update_url' => 'https://cdn.jsdelivr.net/gh/GrafAtRuss/astrocalc@main/updates/astrocalc.xml',
            'ads_enabled' => '0',
            'ads_network' => 'none',
            'ads_block_id' => '',
            'ads_note' => '',
            'ads_context' => '0',
            'ads_transition' => '0',
            'ads_page_natal' => '0',
            'ads_page_character' => '0',
            'ads_page_horoscope' => '0',
            'ads_page_bio' => '0',
            'ads_page_tarot' => '0',
            'ads_page_zodiac' => '0',
            'ads_page_profile' => '0',
            'rustore_enabled' => '0',
            'rustore_app_id' => '',
            'rustore_package' => 'ru.ermakov.astrocalc',
            'rustore_company_id' => '',
            'rustore_public_key' => '',
            'rustore_products' => "premium_month|Premium month|199\npremium_year|Premium year|1490",
            'rustore_deeplink' => 'astrocalc://pay',
            'ai_enabled' => '0',
            'ai_gigachat_key' => '',
            'ai_gigachat_scope' => 'GIGACHAT_API_PERS',
            'ai_gigachat_verify' => '1',
            'ai_yandex_key' => '',
            'ai_yandex_folder' => '',
            'ai_natal_provider' => 'gigachat',
            'ai_natal_model' => 'GigaChat-2',
            'ai_horoscope_provider' => 'gigachat',
            'ai_horoscope_model' => 'GigaChat-3-Ultra',
            'ai_concurrency' => '2',
            'ai_cron_secret' => '',
        ];

        foreach (AccessHelper::GATE_DEFAULT as $key => $value) {
            $base[AccessHelper::gateParam($key)] = $value;
        }

        return $base;
    }

    public static function save(array $input): void
    {
        $current = self::all();
        $flags = array_merge([
            'ads_enabled',
            'ads_context',
            'ads_transition',
            'ads_page_natal',
            'ads_page_character',
            'ads_page_horoscope',
            'ads_page_bio',
            'ads_page_tarot',
            'ads_page_zodiac',
            'ads_page_profile',
            'rustore_enabled',
            'use_approximation',
        ], self::gateNames());

        foreach (self::known() as $key) {
            if (in_array($key, $flags, true)) {
                if (!array_key_exists($key, $input)) {
                    continue;
                }

                $current[$key] = (string) $input[$key] !== '0' && (string) $input[$key] !== '' ? '1' : '0';
                continue;
            }

            if (array_key_exists($key, $input)) {
                $current[$key] = is_scalar($input[$key]) ? trim((string) $input[$key]) : '';
            }
        }

        if (!in_array($current['default_lang'], LangHelper::CODES, true)) {
            $current['default_lang'] = 'ru';
        }

        $networks = ['none', 'yandex', 'vk', 'mytarget', 'admob', 'rustore'];

        if (!in_array($current['ads_network'], $networks, true)) {
            $current['ads_network'] = 'none';
        }

        $clean = AiCatalog::runtime($current);

        foreach ([
            'ai_enabled',
            'ai_gigachat_scope',
            'ai_gigachat_verify',
            'ai_yandex_folder',
            'ai_natal_provider',
            'ai_natal_model',
            'ai_horoscope_provider',
            'ai_horoscope_model',
            'ai_concurrency',
        ] as $key) {
            $current[$key] = $clean[$key];
        }

        $current['ai_gigachat_key'] = trim((string) $current['ai_gigachat_key']);
        $current['ai_yandex_key'] = trim((string) $current['ai_yandex_key']);
        $current['ai_cron_secret'] = substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $current['ai_cron_secret']) ?? '', 0, 64);

        if (array_key_exists('ai_enabled', $input) && $current['ai_cron_secret'] === '') {
            $current['ai_cron_secret'] = bin2hex(random_bytes(16));
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select(['extension_id', 'params'])
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('com_astrocalc'));
        $row = $db->setQuery($query)->loadObject();

        if (!$row) {
            return;
        }

        $stored = json_decode($row->params ?: '{}', true) ?: [];
        $merged = array_merge($stored, $current);

        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($merged, JSON_UNESCAPED_UNICODE)))
            ->where($db->quoteName('extension_id') . ' = ' . (int) $row->extension_id);
        $db->setQuery($query)->execute();

        ComponentHelper::getParams('com_astrocalc')->loadArray($merged);
    }

    public static function products(): array
    {
        $lines = preg_split('/\R/u', self::get('rustore_products')) ?: [];
        $items = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = array_map('trim', explode('|', $line));
            $items[] = [
                'sku' => $parts[0] ?? '',
                'title' => $parts[1] ?? ($parts[0] ?? ''),
                'price' => $parts[2] ?? '',
            ];
        }

        return $items;
    }

    public static function promo(): array
    {
        $data = self::all();
        $on = ($data['ads_enabled'] ?? '0') === '1';
        $pages = [];

        foreach (['natal', 'character', 'horoscope', 'bio', 'tarot', 'zodiac', 'profile'] as $page) {
            $pages[$page] = $on && ($data['ads_page_' . $page] ?? '0') === '1';
        }

        $note = trim(strip_tags((string) ($data['ads_note'] ?? '')));
        $note = function_exists('mb_substr') ? mb_substr($note, 0, 280) : substr($note, 0, 280);

        return [
            'context' => $on && ($data['ads_context'] ?? '0') === '1',
            'text' => $note,
            'transition' => $on && ($data['ads_transition'] ?? '0') === '1',
            'pages' => $pages,
        ];
    }

    public static function publicConfig(string $lang): array
    {
        $data = self::all();

        return [
            'component' => 'com_astrocalc',
            'version' => self::VERSION,
            'language' => $lang,
            'languages' => LangHelper::CODES,
            'approximation' => $data['use_approximation'] === '1',
            'ads' => [
                'enabled' => $data['ads_enabled'] === '1',
                'network' => $data['ads_network'],
                'block_id' => $data['ads_block_id'],
                'note' => $data['ads_note'],
            ],
            'rustore' => [
                'enabled' => $data['rustore_enabled'] === '1',
                'app_id' => $data['rustore_app_id'],
                'package' => $data['rustore_package'],
                'company_id' => $data['rustore_company_id'],
                'deeplink' => $data['rustore_deeplink'],
                'products' => self::products(),
                'public_key_set' => $data['rustore_public_key'] !== '',
            ],
            'update' => [
                'server' => $data['update_url'],
            ],
        ];
    }
}
