<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class Store
{
    private static bool $ready = false;

    public static function ensure(): void
    {
        if (self::$ready) {
            return;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $forecast = 'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__astrocalc_forecast') . ' (
            ' . $db->quoteName('id') . ' int unsigned NOT NULL AUTO_INCREMENT,
            ' . $db->quoteName('person_key') . ' char(40) NOT NULL,
            ' . $db->quoteName('language') . ' char(2) NOT NULL,
            ' . $db->quoteName('period_key') . ' varchar(24) NOT NULL,
            ' . $db->quoteName('payload') . ' mediumtext NOT NULL,
            ' . $db->quoteName('created') . ' datetime NOT NULL,
            PRIMARY KEY (' . $db->quoteName('id') . '),
            UNIQUE KEY ' . $db->quoteName('astrocalc_forecast_lookup') . ' (' . $db->quoteName('person_key') . ', ' . $db->quoteName('language') . ', ' . $db->quoteName('period_key') . ')
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $tarot = 'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__astrocalc_tarot') . ' (
            ' . $db->quoteName('id') . ' int unsigned NOT NULL AUTO_INCREMENT,
            ' . $db->quoteName('account_id') . ' int unsigned NOT NULL DEFAULT 0,
            ' . $db->quoteName('user_key') . ' varchar(64) NOT NULL DEFAULT \'\',
            ' . $db->quoteName('kind') . ' varchar(8) NOT NULL,
            ' . $db->quoteName('period_key') . ' varchar(16) NOT NULL,
            ' . $db->quoteName('cards') . ' text NOT NULL,
            ' . $db->quoteName('created') . ' datetime NOT NULL,
            PRIMARY KEY (' . $db->quoteName('id') . '),
            UNIQUE KEY ' . $db->quoteName('astrocalc_tarot_lookup') . ' (' . $db->quoteName('account_id') . ', ' . $db->quoteName('user_key') . ', ' . $db->quoteName('kind') . ', ' . $db->quoteName('period_key') . ')
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $db->setQuery($forecast)->execute();
        $db->setQuery($tarot)->execute();
        $devices = 'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__astrocalc_devices') . ' (
            ' . $db->quoteName('id') . ' int unsigned NOT NULL AUTO_INCREMENT,
            ' . $db->quoteName('device_code') . ' varchar(64) NOT NULL,
            ' . $db->quoteName('label') . ' varchar(190) NOT NULL DEFAULT \'\',
            ' . $db->quoteName('platform') . ' varchar(32) NOT NULL DEFAULT \'\',
            ' . $db->quoteName('app_version') . ' varchar(32) NOT NULL DEFAULT \'\',
            ' . $db->quoteName('full_access') . ' tinyint NOT NULL DEFAULT 0,
            ' . $db->quoteName('sections') . ' varchar(1000) NOT NULL DEFAULT \'\',
            ' . $db->quoteName('note') . ' varchar(500) NOT NULL DEFAULT \'\',
            ' . $db->quoteName('created') . ' datetime NOT NULL,
            ' . $db->quoteName('modified') . ' datetime NOT NULL,
            ' . $db->quoteName('seen') . ' datetime NOT NULL,
            PRIMARY KEY (' . $db->quoteName('id') . '),
            UNIQUE KEY ' . $db->quoteName('astrocalc_device_code') . ' (' . $db->quoteName('device_code') . ')
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $db->setQuery($devices)->execute();
        self::ensureColumn('#__astrocalc_devices', 'sections', 'varchar(1000) NOT NULL DEFAULT \'\'');
        self::widenSections();
        $natal = 'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__astrocalc_natal') . ' (
            ' . $db->quoteName('id') . ' int unsigned NOT NULL AUTO_INCREMENT,
            ' . $db->quoteName('person_key') . ' char(40) NOT NULL,
            ' . $db->quoteName('language') . ' varchar(16) NOT NULL,
            ' . $db->quoteName('payload') . ' mediumtext NOT NULL,
            ' . $db->quoteName('created') . ' datetime NOT NULL,
            PRIMARY KEY (' . $db->quoteName('id') . '),
            UNIQUE KEY ' . $db->quoteName('astrocalc_natal_lookup') . ' (' . $db->quoteName('person_key') . ', ' . $db->quoteName('language') . ')
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        $db->setQuery($natal)->execute();
        self::widenLanguage('#__astrocalc_forecast', 'language');
        self::$ready = true;
    }

    private static function ensureColumn(string $table, string $name, string $definition): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $columns = array_change_key_case($db->getTableColumns($table), CASE_LOWER);

        if (isset($columns[strtolower($name)])) {
            return;
        }

        $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ADD ' . $db->quoteName($name) . ' ' . $definition)->execute();
    }

    private static function widenSections(): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $table = '#__astrocalc_devices';
        $columns = $db->getTableColumns($table, false);
        $info = $columns['sections'] ?? $columns['SECTIONS'] ?? null;
        $type = is_array($info) ? (string) ($info['Type'] ?? $info['type'] ?? '') : '';

        if (preg_match('/varchar\\((\\d+)\\)/i', $type, $match) && (int) $match[1] >= 1000) {
            return;
        }

        $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' MODIFY ' . $db->quoteName('sections') . ' varchar(1000) NOT NULL DEFAULT \'\'')->execute();
    }

    private static function widenLanguage(string $table, string $column): void
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        try {
            $columns = $db->getTableColumns($table, false);
        } catch (\Throwable $e) {
            return;
        }

        $info = $columns[$column] ?? $columns[strtoupper($column)] ?? null;
        $type = is_array($info) ? (string) ($info['Type'] ?? $info['type'] ?? '') : '';

        if (preg_match('/(?:var)?char\\((\\d+)\\)/i', $type, $match) && (int) $match[1] >= 16) {
            return;
        }

        if ($type === '') {
            return;
        }

        $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' MODIFY ' . $db->quoteName($column) . ' varchar(16) NOT NULL')->execute();
    }

    public static function natalGet(string $person, string $lang): ?array
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('payload'))
            ->from($db->quoteName('#__astrocalc_natal'))
            ->where($db->quoteName('person_key') . ' = ' . $db->quote($person))
            ->where($db->quoteName('language') . ' = ' . $db->quote($lang));
        $raw = (string) $db->setQuery($query)->loadResult();
        $data = json_decode($raw, true);

        return is_array($data) ? $data : null;
    }

    public static function natalPut(string $person, string $lang, array $payload): void
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $created = gmdate('Y-m-d H:i:s');
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__astrocalc_natal'))
            ->columns([
                $db->quoteName('person_key'),
                $db->quoteName('language'),
                $db->quoteName('payload'),
                $db->quoteName('created'),
            ])
            ->values(implode(',', [
                $db->quote($person),
                $db->quote($lang),
                $db->quote($encoded),
                $db->quote($created),
            ]));

        try {
            $db->setQuery($query)->execute();
        } catch (\Throwable $e) {
            $update = $db->getQuery(true)
                ->update($db->quoteName('#__astrocalc_natal'))
                ->set($db->quoteName('payload') . ' = ' . $db->quote($encoded))
                ->set($db->quoteName('created') . ' = ' . $db->quote($created))
                ->where($db->quoteName('person_key') . ' = ' . $db->quote($person))
                ->where($db->quoteName('language') . ' = ' . $db->quote($lang));
            $db->setQuery($update)->execute();
        }
    }

    public static function personKey(array $data): string
    {
        $payload = implode('|', [
            (string) ($data['birth_date'] ?? ''),
            (string) ($data['birth_time'] ?? ''),
            (string) ($data['timezone'] ?? ''),
            number_format((float) ($data['latitude'] ?? 0), 2, '.', ''),
            number_format((float) ($data['longitude'] ?? 0), 2, '.', ''),
        ]);

        return sha1($payload);
    }

    public static function forecastGet(string $person, string $lang, string $periodKey): ?array
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('payload'))
            ->from($db->quoteName('#__astrocalc_forecast'))
            ->where($db->quoteName('person_key') . ' = ' . $db->quote($person))
            ->where($db->quoteName('language') . ' = ' . $db->quote($lang))
            ->where($db->quoteName('period_key') . ' = ' . $db->quote($periodKey));
        $raw = (string) $db->setQuery($query)->loadResult();
        $data = json_decode($raw, true);

        return is_array($data) ? $data : null;
    }

    public static function forecastPut(string $person, string $lang, string $periodKey, array $payload): void
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $created = (new \DateTime('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__astrocalc_forecast'))
            ->columns([
                $db->quoteName('person_key'),
                $db->quoteName('language'),
                $db->quoteName('period_key'),
                $db->quoteName('payload'),
                $db->quoteName('created'),
            ])
            ->values(implode(',', [
                $db->quote($person),
                $db->quote($lang),
                $db->quote($periodKey),
                $db->quote($encoded),
                $db->quote($created),
            ]));

        try {
            $db->setQuery($query)->execute();
        } catch (\Throwable $e) {
            $update = $db->getQuery(true)
                ->update($db->quoteName('#__astrocalc_forecast'))
                ->set($db->quoteName('payload') . ' = ' . $db->quote($encoded))
                ->set($db->quoteName('created') . ' = ' . $db->quote($created))
                ->where($db->quoteName('person_key') . ' = ' . $db->quote($person))
                ->where($db->quoteName('language') . ' = ' . $db->quote($lang))
                ->where($db->quoteName('period_key') . ' = ' . $db->quote($periodKey));
            $db->setQuery($update)->execute();
        }
    }

    public static function tarotGet(int $accountId, string $userKey, string $kind, string $periodKey): ?array
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('cards'))
            ->from($db->quoteName('#__astrocalc_tarot'))
            ->where($db->quoteName('account_id') . ' = ' . $accountId)
            ->where($db->quoteName('user_key') . ' = ' . $db->quote($userKey))
            ->where($db->quoteName('kind') . ' = ' . $db->quote($kind))
            ->where($db->quoteName('period_key') . ' = ' . $db->quote($periodKey));
        $raw = (string) $db->setQuery($query)->loadResult();
        $data = json_decode($raw, true);

        return is_array($data) ? $data : null;
    }

    public static function tarotPut(int $accountId, string $userKey, string $kind, string $periodKey, array $cards): void
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__astrocalc_tarot'))
            ->columns([
                $db->quoteName('account_id'),
                $db->quoteName('user_key'),
                $db->quoteName('kind'),
                $db->quoteName('period_key'),
                $db->quoteName('cards'),
                $db->quoteName('created'),
            ])
            ->values(implode(',', [
                (string) $accountId,
                $db->quote($userKey),
                $db->quote($kind),
                $db->quote($periodKey),
                $db->quote(json_encode($cards, JSON_UNESCAPED_UNICODE)),
                $db->quote((new \DateTime('now', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s')),
            ]));

        try {
            $db->setQuery($query)->execute();
        } catch (\Throwable $e) {
            return;
        }
    }

    public static function deviceGet(string $code): ?array
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__astrocalc_devices'))
            ->where($db->quoteName('device_code') . ' = ' . $db->quote($code));
        $row = $db->setQuery($query)->loadAssoc();

        return is_array($row) ? $row : null;
    }

    public static function deviceList(): array
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__astrocalc_devices'))
            ->order($db->quoteName('seen') . ' DESC');
        $rows = $db->setQuery($query, 0, 300)->loadAssocList();

        return is_array($rows) ? $rows : [];
    }

    public static function deviceUpsert(string $code, string $label, string $platform, string $version): array
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $now = gmdate('Y-m-d H:i:s');
        $existing = self::deviceGet($code);

        if ($existing === null) {
            $query = $db->getQuery(true)
                ->insert($db->quoteName('#__astrocalc_devices'))
                ->columns([
                    $db->quoteName('device_code'),
                    $db->quoteName('label'),
                    $db->quoteName('platform'),
                    $db->quoteName('app_version'),
                    $db->quoteName('full_access'),
                    $db->quoteName('sections'),
                    $db->quoteName('note'),
                    $db->quoteName('created'),
                    $db->quoteName('modified'),
                    $db->quoteName('seen'),
                ])
                ->values(implode(',', [
                    $db->quote($code),
                    $db->quote($label),
                    $db->quote($platform),
                    $db->quote($version),
                    '0',
                    $db->quote(''),
                    $db->quote(''),
                    $db->quote($now),
                    $db->quote($now),
                    $db->quote($now),
                ]));

            try {
                $db->setQuery($query)->execute();
            } catch (\Throwable $e) {
                $existing = self::deviceGet($code);
            }
        }

        $existing = self::deviceGet($code);

        if ($existing === null) {
            return [];
        }

        $sets = [
            $db->quoteName('seen') . ' = ' . $db->quote($now),
            $db->quoteName('modified') . ' = ' . $db->quote($now),
        ];

        if ($label !== '') {
            $sets[] = $db->quoteName('label') . ' = ' . $db->quote($label);
        }

        if ($platform !== '') {
            $sets[] = $db->quoteName('platform') . ' = ' . $db->quote($platform);
        }

        if ($version !== '') {
            $sets[] = $db->quoteName('app_version') . ' = ' . $db->quote($version);
        }

        $update = $db->getQuery(true)
            ->update($db->quoteName('#__astrocalc_devices'))
            ->set($sets)
            ->where($db->quoteName('device_code') . ' = ' . $db->quote($code));
        $db->setQuery($update)->execute();
        $row = self::deviceGet($code);

        return is_array($row) ? $row : [];
    }

    public static function deviceSetAccess(string $code, int $full): void
    {
        self::deviceUpsert($code, '', '', '');
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__astrocalc_devices'))
            ->set($db->quoteName('full_access') . ' = ' . ($full === 1 ? 1 : 0))
            ->set($db->quoteName('modified') . ' = ' . $db->quote(gmdate('Y-m-d H:i:s')))
            ->where($db->quoteName('device_code') . ' = ' . $db->quote($code));
        $db->setQuery($query)->execute();
    }

    public static function deviceSetNote(string $code, string $note): void
    {
        self::deviceUpsert($code, '', '', '');
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__astrocalc_devices'))
            ->set($db->quoteName('note') . ' = ' . $db->quote($note))
            ->set($db->quoteName('modified') . ' = ' . $db->quote(gmdate('Y-m-d H:i:s')))
            ->where($db->quoteName('device_code') . ' = ' . $db->quote($code));
        $db->setQuery($query)->execute();
    }

    public static function deviceSetSections(string $code, string $sections): void
    {
        self::deviceUpsert($code, '', '', '');
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__astrocalc_devices'))
            ->set($db->quoteName('sections') . ' = ' . $db->quote($sections))
            ->set($db->quoteName('modified') . ' = ' . $db->quote(gmdate('Y-m-d H:i:s')))
            ->where($db->quoteName('device_code') . ' = ' . $db->quote($code));
        $db->setQuery($query)->execute();
    }

    public static function deviceDelete(string $code): void
    {
        self::ensure();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__astrocalc_devices'))
            ->where($db->quoteName('device_code') . ' = ' . $db->quote($code));
        $db->setQuery($query)->execute();
    }
}
