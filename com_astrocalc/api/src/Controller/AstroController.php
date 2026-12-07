<?php

namespace Ermakov\Component\Astrocalc\Api\Controller;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\HoroscopeHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\NatalHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\PsychomatrixHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\RequestHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;

class AstroController extends BaseController
{
    public function natal(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(NatalHelper::calculate(
            (string) ($data['birth_date'] ?? ''),
            (string) $data['birth_time'],
            (float) $data['latitude'],
            (float) $data['longitude'],
            (string) $data['timezone'],
            (string) $data['lang']
        ));
    }

    public function psychomatrix(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(PsychomatrixHelper::calculate((string) ($data['birth_date'] ?? ''), (string) $data['lang']));
    }

    public function horoscope(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(HoroscopeHelper::get(
            (string) ($data['birth_date'] ?? ''),
            (string) $data['period'],
            (string) $data['lang']
        ));
    }

    public function appconfig(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(ParamsHelper::publicConfig((string) $data['lang']), true);
    }

    private function send(array $payload, bool $forceOk = false): void
    {
        $ok = $forceOk || !isset($payload['error']);
        $code = $ok ? 200 : 400;
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('status', (string) $code, true);
        echo new JsonResponse($payload, $ok ? null : (string) ($payload['error'] ?? 'error'), !$ok);
        $this->app->close();
    }
}
