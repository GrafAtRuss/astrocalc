<?php

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;

return new class () implements InstallerScriptInterface {
    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }

        if (version_compare(PHP_VERSION, '8.1.0', '<')) {
            Factory::getApplication()->enqueueMessage('Astro Calculator requires PHP 8.1 or newer.', 'error');

            return false;
        }

        if (version_compare(JVERSION, '4.3.0', '<')) {
            Factory::getApplication()->enqueueMessage('Astro Calculator requires Joomla 4.3, 5 or 6.', 'error');

            return false;
        }

        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (!in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__extensions'))
            ->set($db->quoteName('enabled') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('astrocalc'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('webservices'));
        $db->setQuery($query)->execute();

        $store = JPATH_ADMINISTRATOR . '/components/com_astrocalc/src/Helper/Store.php';

        if (is_file($store)) {
            require_once $store;
            \Ermakov\Component\Astrocalc\Administrator\Helper\Store::ensure();
        }

        $this->registerUpdateSites();
        $this->publishUpdateManifest();

        return true;
    }

    private function registerUpdateSites(): void
    {
        $servers = [
            'Astro Calculator' => 'https://cdn.jsdelivr.net/gh/GrafAtRuss/astrocalc@main/updates/astrocalc.xml',
            'Astro Calculator GitHub' => 'https://raw.githubusercontent.com/GrafAtRuss/astrocalc/main/updates/astrocalc.xml',
            'Astro Calculator Site' => 'https://xn----8sbgknpmsdm.xn--p1ai/updates/astrocalc.xml',
        ];

        try {
            $db = Factory::getDbo();
            $extensionId = (int) $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName('extension_id'))
                    ->from($db->quoteName('#__extensions'))
                    ->where($db->quoteName('type') . ' = ' . $db->quote('package'))
                    ->where($db->quoteName('element') . ' = ' . $db->quote('pkg_astrocalc'))
            )->loadResult();
            $siteColumns = array_change_key_case($db->getTableColumns('#__update_sites'), CASE_LOWER);

            foreach ($servers as $name => $location) {
                $siteId = (int) $db->setQuery(
                    $db->getQuery(true)
                        ->select($db->quoteName('update_site_id'))
                        ->from($db->quoteName('#__update_sites'))
                        ->where($db->quoteName('location') . ' = ' . $db->quote($location))
                )->loadResult();

                if ($siteId === 0) {
                    $row = new \stdClass();
                    $row->name = $name;
                    $row->type = 'extension';
                    $row->location = $location;
                    $row->enabled = 1;

                    if (isset($siteColumns['extra_query'])) {
                        $row->extra_query = '';
                    }

                    if (isset($siteColumns['last_check_timestamp'])) {
                        $row->last_check_timestamp = 0;
                    }

                    $db->insertObject('#__update_sites', $row, 'update_site_id');
                    $siteId = (int) ($row->update_site_id ?? 0);
                } else {
                    $db->setQuery(
                        $db->getQuery(true)
                            ->update($db->quoteName('#__update_sites'))
                            ->set($db->quoteName('enabled') . ' = 1')
                            ->set($db->quoteName('name') . ' = ' . $db->quote($name))
                            ->where($db->quoteName('update_site_id') . ' = ' . $siteId)
                    )->execute();
                }

                if ($extensionId > 0 && $siteId > 0) {
                    $linked = (int) $db->setQuery(
                        $db->getQuery(true)
                            ->select('COUNT(*)')
                            ->from($db->quoteName('#__update_sites_extensions'))
                            ->where($db->quoteName('update_site_id') . ' = ' . $siteId)
                            ->where($db->quoteName('extension_id') . ' = ' . $extensionId)
                    )->loadResult();

                    if ($linked === 0) {
                        $link = new \stdClass();
                        $link->update_site_id = $siteId;
                        $link->extension_id = $extensionId;
                        $db->insertObject('#__update_sites_extensions', $link);
                    }
                }
            }
        } catch (\Throwable $error) {
            // The manifest servers stay even if the table write fails.
        }
    }

    private function publishUpdateManifest(): void
    {
        $directory = JPATH_ROOT . '/updates';

        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            return;
        }

        $sources = [
            'https://raw.githubusercontent.com/GrafAtRuss/astrocalc/main/updates/astrocalc.xml',
            'https://cdn.jsdelivr.net/gh/GrafAtRuss/astrocalc@main/updates/astrocalc.xml',
        ];
        $body = '';
        $context = stream_context_create([
            'http' => ['timeout' => 8],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);

        foreach ($sources as $canonical) {
            $fetched = @file_get_contents($canonical, false, $context);

            if (is_string($fetched) && str_contains($fetched, '<updates')) {
                $body = $fetched;
                break;
            }
        }

        if ($body === '') {
            $body = <<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<updates>
	<update>
		<name>Астрокалькулятор</name>
		<description>Natal reading, character, scored horoscope, biorhythms, tarot and RuStore account access for Joomla 4.3, 5 and 6.</description>
		<element>pkg_astrocalc</element>
		<type>package</type>
		<client>site</client>
		<version>1.8.1</version>
		<infourl title="Astro Calculator">https://github.com/GrafAtRuss/astrocalc</infourl>
		<downloads>
			<downloadurl type="full" format="zip">https://github.com/GrafAtRuss/astrocalc/releases/download/v1.8.1/pkg_astrocalc-1.8.1-j4-j6.zip</downloadurl>
		</downloads>
		<tags>
			<tag>stable</tag>
		</tags>
		<maintainer>Ermakov Alexey</maintainer>
		<maintainerurl>https://github.com/GrafAtRuss</maintainerurl>
		<targetplatform name="joomla" version="(4\.[3-9]|5|6)\."/>
		<php_minimum>8.1.0</php_minimum>
	</update>
</updates>
XML;
        }

        @file_put_contents($directory . '/astrocalc.xml', $body);
    }
};
