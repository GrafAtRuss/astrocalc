<?php

namespace Ermakov\Component\Astrocalc\Administrator\Controller;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\AccessHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\Store;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class AccessController extends BaseController
{
    public function add()
    {
        $this->checkToken();
        $this->checkManage();
        $code = AccessHelper::code((string) $this->input->post->getString('code', ''));

        if ($code === '') {
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_BAD'), 'warning');
            $this->back();

            return;
        }

        Store::deviceUpsert(
            $code,
            $this->clip((string) $this->input->post->getString('label', '')),
            'manual',
            ''
        );

        if ($this->input->post->getInt('grant_now', 0) === 1) {
            Store::deviceSetAccess($code, 1);
        }

        $note = $this->clip((string) $this->input->post->getString('note', ''), 500);

        if ($note !== '') {
            Store::deviceSetNote($code, $note);
        }

        $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_SAVED'));
        $this->back();
    }

    public function grant()
    {
        $this->flip(1, 'COM_ASTROCALC_ACCESS_GRANTED');
    }

    public function revoke()
    {
        $this->flip(0, 'COM_ASTROCALC_ACCESS_REVOKED');
    }

    public function note()
    {
        $this->checkToken();
        $this->checkManage();
        $code = AccessHelper::code((string) $this->input->post->getString('code', ''));

        if ($code === '') {
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_BAD'), 'warning');
            $this->back();

            return;
        }

        Store::deviceSetNote($code, $this->clip((string) $this->input->post->getString('note', ''), 500));
        $this->app->enqueueMessage(Text::_('COM_ASTROCALC_SAVED'));
        $this->back();
    }

    public function sections()
    {
        $this->checkToken();
        $this->checkManage();
        $code = AccessHelper::code((string) $this->input->post->getString('code', ''));

        if ($code === '') {
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_BAD'), 'warning');
            $this->back();

            return;
        }

        $raw = $this->input->post->get('sections', [], 'array');
        Store::deviceSetSections($code, AccessHelper::paidList(is_array($raw) ? $raw : []));
        $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_SECTIONS_SAVED'));
        $this->back();
    }

    public function remove()
    {
        $this->checkToken();
        $this->checkManage();
        $code = AccessHelper::code((string) $this->input->post->getString('code', ''));

        if ($code !== '') {
            Store::deviceDelete($code);
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_DELETED'));
        }

        $this->back();
    }

    private function flip(int $full, string $message): void
    {
        $this->checkToken();
        $this->checkManage();
        $code = AccessHelper::code((string) $this->input->post->getString('code', ''));

        if ($code === '') {
            $this->app->enqueueMessage(Text::_('COM_ASTROCALC_ACCESS_BAD'), 'warning');
            $this->back();

            return;
        }

        Store::deviceSetAccess($code, $full);
        $this->app->enqueueMessage(Text::_($message));
        $this->back();
    }

    private function back(): void
    {
        $this->setRedirect(Route::_('index.php?option=com_astrocalc&view=access', false));
    }

    private function checkManage(): void
    {
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function clip(string $value, int $max = 190): string
    {
        $value = trim(strip_tags($value));

        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }
}
