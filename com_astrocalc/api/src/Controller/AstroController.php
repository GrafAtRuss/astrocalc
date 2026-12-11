<?php

namespace Ermakov\Component\Astrocalc\Api\Controller;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\AccessHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\AiJob;
use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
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
        $this->send(AccessHelper::present(NatalHelper::calculate(
            (string) ($data['birth_date'] ?? ''),
            (string) $data['birth_time'],
            (float) $data['latitude'],
            (float) $data['longitude'],
            (string) $data['timezone'],
            (string) $data['lang']
        ), $data, 'natal'));
    }

    public function psychomatrix(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(AccessHelper::present(
            PsychomatrixHelper::calculate((string) ($data['birth_date'] ?? ''), (string) $data['lang']),
            $data,
            'psychomatrix'
        ));
    }

    public function horoscope(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(AccessHelper::present(HoroscopeHelper::get($data), $data, 'horoscope'));
    }

    public function biorhythm(): void
    {
        $data = RequestHelper::collect($this->input);
        $on = (string) ($data['on_date'] ?? '');
        $this->send(AccessHelper::present(BiorhythmHelper::calculate(
            (string) ($data['birth_date'] ?? ''),
            $on,
            (string) $data['timezone'],
            (string) $data['lang']
        ), $data, 'biorhythm'));
    }

    public function tarotday(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(AccessHelper::present($this->tarot('daily', $data), $data, 'tarot_day'));
    }

    public function tarotweek(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(AccessHelper::present($this->tarot('weekly', $data), $data, 'tarot_week'));
    }

    public function access(): void
    {
        $data = RequestHelper::collect($this->input);
        $this->send(AccessHelper::register($data));
    }

    public function cron(): void
    {
        $given = trim((string) $this->input->server->getString('HTTP_X_ASTROCALC_SECRET', ''));
        $raw = file_get_contents('php://input') ?: '';
        $json = json_decode($raw, true);
        $json = is_array($json) ? $json : [];

        if ($given === '') {
            $given = trim((string) $this->input->get->getString('secret', ''));
        }

        if ($given === '' && isset($json['secret'])) {
            $given = trim((string) $json['secret']);
        }

        if ($given === '') {
            $given = trim((string) $this->input->post->getString('secret', ''));
        }

        $expected = ParamsHelper::get('ai_cron_secret');

        if ($expected === '' || !hash_equals($expected, $given)) {
            $this->send(['error' => 'forbidden']);

            return;
        }

        $period = trim((string) ($json['period'] ?? ''));

        if ($period === '') {
            $period = trim((string) $this->input->post->getString('period', ''));
        }

        if ($period === '') {
            $period = trim((string) $this->input->get->getString('period', ''));
        }

        $this->send(AiJob::cron($period), true);
    }

    public function options(): void
    {
        $this->cors();
        $this->app->setHeader('status', '204', true);
        $this->app->close();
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
        $this->cors();
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('status', (string) $code, true);
        echo new JsonResponse($payload, $ok ? null : (string) ($payload['error'] ?? 'error'), !$ok);
        $this->app->close();
    }

    private function cors(): void
    {
        $this->app->setHeader('Access-Control-Allow-Origin', '*', true);
        $this->app->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Joomla-Token, X-Astrocalc-Secret', true);
        $this->app->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS', true);
        $this->app->setHeader('Access-Control-Max-Age', '86400', true);
    }
}
