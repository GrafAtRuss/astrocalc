<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\Input\Input;

class RequestHelper
{
    public static function collect(Input $input): array
    {
        $raw = file_get_contents('php://input') ?: '';
        $json = json_decode($raw, true);
        $data = is_array($json) ? $json : [];

        foreach (['birth_date', 'birth_time', 'timezone', 'period', 'lang', 'user_key', 'on_date', 'device_code', 'label', 'platform', 'app_version', 'sign'] as $key) {
            $value = $input->getString($key, '');

            if ($value !== '') {
                $data[$key] = $value;
            }
        }

        if ($input->get('latitude', null, 'raw') !== null) {
            $data['latitude'] = $input->getFloat('latitude');
        }

        if ($input->get('longitude', null, 'raw') !== null) {
            $data['longitude'] = $input->getFloat('longitude');
        }

        $data['birth_time'] = $data['birth_time'] ?? '12:00:00';
        $data['timezone'] = $data['timezone'] ?? 'UTC';
        $data['period'] = $data['period'] ?? 'today';
        $data['latitude'] = isset($data['latitude']) ? (float) $data['latitude'] : 0.0;
        $data['longitude'] = isset($data['longitude']) ? (float) $data['longitude'] : 0.0;
        $data['lang'] = LangHelper::normalize($data['lang'] ?? '');

        return $data;
    }
}
