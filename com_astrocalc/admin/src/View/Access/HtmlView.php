<?php

namespace Ermakov\Component\Astrocalc\Administrator\View\Access;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\Store;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $rows = [];

    public function display($tpl = null)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->rows = Store::deviceList();
        ToolbarHelper::title(Text::_('COM_ASTROCALC_ACCESS'), 'unlock');
        parent::display($tpl);
    }
}
