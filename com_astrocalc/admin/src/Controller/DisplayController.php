<?php

namespace Ermakov\Component\Astrocalc\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = [])
    {
        $view = $this->input->getCmd('view', 'dashboard');

        if (!in_array($view, ['dashboard', 'settings', 'apitest', 'guide', 'access', 'ai'], true)) {
            $view = 'dashboard';
            $this->input->set('view', $view);
        }

        return parent::display($cachable, $urlparams);
    }
}
