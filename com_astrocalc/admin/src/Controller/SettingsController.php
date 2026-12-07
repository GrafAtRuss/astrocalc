<?php

namespace Ermakov\Component\Astrocalc\Administrator\Controller;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\UpdateHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

class SettingsController extends BaseController
{
    public function save()
    {
        $this->checkToken();
        $this->checkManage();

        $data = $this->input->post->get('jform', [], 'array');
        ParamsHelper::save($data);
        $this->app->enqueueMessage(Text::_('COM_ASTROCALC_SAVED'));
        $this->setRedirect(Route::_('index.php?option=com_astrocalc&view=settings', false));
    }

    public function check()
    {
        $this->checkToken('get');
        $this->checkManage();

        $result = UpdateHelper::check();
        $this->app->enqueueMessage($result['message'], $result['ok'] ? 'message' : 'warning');
        $this->setRedirect(Route::_('index.php?option=com_astrocalc&view=settings', false));
    }

    private function checkManage(): void
    {
        if (!$this->app->getIdentity()->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
