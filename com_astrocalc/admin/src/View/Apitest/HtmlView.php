<?php

namespace Ermakov\Component\Astrocalc\Administrator\View\Apitest;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\AccessHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\BiorhythmHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\HoroscopeHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\LangHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\NatalHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\PsychomatrixHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\RequestHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\TarotHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\Texts;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $form;
    public $result;
    public $periods;

    public function display($tpl = null)
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $input = $app->getInput();
        $lang = LangHelper::normalize($app->getLanguage()->getTag());
        $this->periods = [];

        foreach (HoroscopeHelper::PERIODS as $period) {
            $this->periods[$period] = Texts::line('period_' . $period, $lang);
        }

        $this->form = [
            'endpoint' => $input->getCmd('endpoint', 'natal'),
            'birth_date' => $input->getString('birth_date', '1990-05-17'),
            'birth_time' => $input->getString('birth_time', '12:00:00'),
            'timezone' => $input->getString('timezone', 'UTC'),
            'latitude' => $input->getString('latitude', '55.7558'),
            'longitude' => $input->getString('longitude', '37.6173'),
            'period' => $input->getCmd('period', 'today'),
            'lang' => $input->getCmd('lang', ParamsHelper::get('default_lang', 'ru')),
            'user_key' => $input->getString('user_key', 'demo'),
            'device_code' => $input->getString('device_code', ''),
            'on_date' => $input->getString('on_date', ''),
        ];
        $this->result = null;

        if (strtoupper($input->getMethod()) === 'POST') {
            if (!Session::checkToken()) {
                $app->enqueueMessage(Text::_('JINVALID_TOKEN'), 'error');
            } else {
                $this->result = $this->run();
            }
        }

        ToolbarHelper::title(Text::_('COM_ASTROCALC_APITEST'), 'play');

        parent::display($tpl);
    }

    private function run(): array
    {
        $data = RequestHelper::collect(Factory::getApplication()->getInput());
        $endpoint = $this->form['endpoint'];
        $user = Factory::getApplication()->getIdentity();
        $key = TarotHelper::userKey((string) ($data['user_key'] ?? ''));

        if ($endpoint === 'access') {
            return AccessHelper::register($data);
        }

        if ($endpoint === 'psychomatrix') {
            $result = PsychomatrixHelper::calculate((string) ($data['birth_date'] ?? ''), (string) $data['lang']);
        } elseif ($endpoint === 'horoscope') {
            $result = HoroscopeHelper::get($data);
        } elseif ($endpoint === 'biorhythm') {
            $result = BiorhythmHelper::calculate(
                (string) ($data['birth_date'] ?? ''),
                (string) ($data['on_date'] ?? ''),
                (string) $data['timezone'],
                (string) $data['lang']
            );
        } elseif ($endpoint === 'tarot_day') {
            $result = TarotHelper::daily((int) $user->id, $key, (string) $data['timezone'], (string) $data['lang']);
        } elseif ($endpoint === 'tarot_week') {
            $result = TarotHelper::weekly((int) $user->id, $key, (string) $data['timezone'], (string) $data['lang']);
        } else {
            $result = NatalHelper::calculate(
                (string) ($data['birth_date'] ?? ''),
                (string) $data['birth_time'],
                (float) $data['latitude'],
                (float) $data['longitude'],
                (string) $data['timezone'],
                (string) $data['lang']
            );
            $endpoint = 'natal';
        }

        return AccessHelper::present($result, $data, $endpoint);
    }
}
