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

        return true;
    }
};
