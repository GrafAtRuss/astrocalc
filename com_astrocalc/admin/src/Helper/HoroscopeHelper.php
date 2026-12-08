<?php

namespace Ermakov\Component\Astrocalc\Administrator\Helper;

defined('_JEXEC') or die;

class HoroscopeHelper
{
    public const PERIODS = ['yesterday', 'today', 'tomorrow', 'day_after', 'week', 'month', 'year'];

    public static function get(array $data): array
    {
        return ForecastHelper::build($data);
    }
}
