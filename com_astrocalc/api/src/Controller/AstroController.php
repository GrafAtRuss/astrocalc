<?php

namespace Ermakov\Component\Astrocalc\Api\Controller;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\BiorhythmHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\HoroscopeHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\NatalHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\PsychomatrixHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\RequestHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\TarotHelper;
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
        $this->send(HoroscopeHelper::get($data));
    }

    public function biorhythm(): void
    {
        $data = RequestHelper::collect($this->input);
        $on = (string) ($data['on_date'] ?? '');
        $this->send(BiorhythmHelper::calculate(
            (string) ($data['birth_date'] ?? ''),
            $on,
            (string) $data['timezone'],
            (string) $data['lang']
        ));
    }

    public function tarotday(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send($this->tarot('daily', $data));
    }

    public function tarotweek(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send($this->tarot('weekly', $data));
    }

    private function tarot(string $method, array $data): array
    {
        $id = (int) ($this->app->getIdentity()->id ?? 0);
        $key = TarotHelper::userKey((string) ($data['user_key'] ?? ''));

        return $method === 'weekly'
            ? TarotHelper::weekly($id, $key, (string) $data['timezone'], (string) $data['lang'])
            : TarotHelper::daily($id, $key, (string) $data['timezone'], (string) $data['lang']);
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
