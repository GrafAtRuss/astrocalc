<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class ParamsHelper
{
    public const VERSION = '1.2.1';

    public const KEYS = [
        'default_lang',
        'use_approximation',
        'update_url',
        'ads_enabled',
        'ads_network',
        'ads_block_id',
        'ads_note',
        'rustore_enabled',
        'rustore_app_id',
        'rustore_package',
        'rustore_company_id',
        'rustore_public_key',
        'rustore_products',
        'rustore_deeplink',
    ];

    public static function all(): array
    {
        $params = ComponentHelper::getParams('com_astrocalc');
        $data = [];

        foreach (self::KEYS as $key) {
            $data[$key] = (string) $params->get($key, self::defaults()[$key] ?? '');
        }

        return $data;
    }

    public static function get(string $key, string $default = ''): string
    {
        $params = ComponentHelper::getParams('com_astrocalc');

        return (string) $params->get($key, self::defaults()[$key] ?? $default);
    }

    public static function defaults(): array
    {
        return [
            'default_lang' => 'ru',
            'use_approximation' => '1',
            'update_url' => 'https://raw.githubusercontent.com/GrafAtRuss/astrocalc/main/updates/astrocalc.xml',
            'ads_enabled' => '0',
            'ads_network' => 'none',
            'ads_block_id' => '',
            'ads_note' => '',
            'rustore_enabled' => '0',
            'rustore_app_id' => '',
            'rustore_package' => 'ru.grafatruss.astrocalc',
            'rustore_company_id' => '',
            'rustore_public_key' => '',
            'rustore_products' => "premium_month|Premium month|199\npremium_year|Premium year|1490",
            'rustore_deeplink' => 'astrocalc://pay',
        ];
    }

    public static function save(array $input): void
    {
        $current = self::all();
        $flags = ['ads_enabled', 'rustore_enabled', 'use_approximation'];

        foreach (self::KEYS as $key) {
            if (in_array($key, $flags, true)) {
                $current[$key] = !empty($input[$key]) && (string) $input[$key] !== '0' ? '1' : '0';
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
