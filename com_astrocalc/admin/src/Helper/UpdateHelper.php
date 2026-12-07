<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Language\Text;

class UpdateHelper
{
    public static function check(): array
    {
        $url = ParamsHelper::get('update_url');

        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL)) {
            return ['ok' => false, 'message' => Text::_('COM_ASTROCALC_UPDATE_FAIL'), 'remote' => ''];
        }

        try {
            $http = (new HttpFactory())->getHttp(['timeout' => 12]);
            $response = $http->get($url);
            $body = (string) $response->body;
            $code = (int) $response->code;
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => Text::sprintf('COM_ASTROCALC_UPDATE_FAIL_DETAIL', $e->getMessage()), 'remote' => ''];
        }

        if ($code >= 400 || $body === '') {
            return ['ok' => false, 'message' => Text::sprintf('COM_ASTROCALC_UPDATE_FAIL_DETAIL', (string) $code), 'remote' => ''];
        }

        $xml = @simplexml_load_string($body);

        if (!$xml || !isset($xml->update)) {
            return ['ok' => false, 'message' => Text::_('COM_ASTROCALC_UPDATE_FAIL'), 'remote' => ''];
        }

        $remote = (string) $xml->update->version;
        $current = ParamsHelper::VERSION;
        $newer = version_compare($remote, $current, '>');
        $message = $newer
            ? Text::sprintf('COM_ASTROCALC_UPDATE_NEWER', $remote, $current)
            : Text::sprintf('COM_ASTROCALC_UPDATE_CURRENT_OK', $current, $remote);

        return ['ok' => true, 'newer' => $newer, 'message' => $message, 'remote' => $remote, 'current' => $current];
    }
}
