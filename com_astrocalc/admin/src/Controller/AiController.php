<?php

namespace Ermakov\Component\Astrocalc\Administrator\Controller;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\AiClient;
use Ermakov\Component\Astrocalc\Administrator\Helper\AiJob;
use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class AiController extends BaseController
{
    public function save()
    {
        $this->checkToken();
        $this->checkManage();
        ParamsHelper::save($this->input->post->get('jform', [], 'array'));
        $this->app->enqueueMessage(Text::_('COM_ASTROCALC_AI_SAVED'));
        $this->setRedirect(Route::_('index.php?option=com_astrocalc&view=ai', false));
    }

    public function test()
    {
        $this->checkToken();
        $this->checkManage();
        $which = $this->input->post->getCmd('ai_which', 'gigachat');
        $result = AiClient::test($which, $this->input->post->get('jform', [], 'array'));

        if (!empty($result['ok'])) {
            $reply = trim((string) ($result['text'] ?? ''));
            $reply = function_exists('mb_substr') ? mb_substr($reply, 0, 120) : substr($reply, 0, 120);
            $this->app->enqueueMessage(Text::sprintf('COM_ASTROCALC_AI_TEST_OK', $reply));
        } elseif (($result['error'] ?? '') === 'no_key') {
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_AI_NO_KEY'), 'warning');
        } else {
            $this->app->enqueueMessage(Text::sprintf('COM_ASTROCALC_AI_TEST_FAIL', (string) ($result['error'] ?? '')), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_astrocalc&view=ai', false));
    }

    public function horoscope()
    {
        $this->checkToken();
        $this->checkManage();
        $data = $this->input->post->get('jform', [], 'array');
        $period = (string) ($data['ai_manual_period'] ?? 'today');
        $rewrite = (string) ($data['ai_rewrite'] ?? '0') === '1';
        $result = AiJob::manual($period, $rewrite);

        if (($result['state'] ?? '') === 'off') {
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_AI_OFF'), 'warning');
        } elseif (($result['state'] ?? '') === 'model') {
            $parts = explode('|', (string) ($result['detail'] ?? ''), 2);
            $this->app->enqueueMessage(Text::sprintf(
                'COM_ASTROCALC_AI_MODEL_MISS',
                $parts[0] !== '' ? $parts[0] : '?',
                $parts[1] ?? ''
            ), 'error');
        } else {
            $this->app->enqueueMessage(Text::sprintf(
                'COM_ASTROCALC_AI_JOB',
                Text::_('COM_ASTROCALC_AI_P_' . strtoupper((string) $result['period'])),
                (int) $result['written'],
                (int) $result['failed'],
                (int) $result['skipped'],
                (int) $result['remaining']
            ), !empty($result['failed']) ? 'warning' : 'message');

            if (!empty($result['detail'])) {
                $this->app->enqueueMessage(Text::sprintf('COM_ASTROCALC_AI_JOB_DETAIL', (string) $result['detail']), 'warning');
            }
        }

        $this->setRedirect(Route::_('index.php?option=com_astrocalc&view=ai', false));
    }

    private function checkManage(): void
    {
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
