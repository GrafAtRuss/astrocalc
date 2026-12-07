<?php

namespace Ermakov\Component\Astrocalc\Administrator\View\Settings;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $version;
    public $params;
    public $keySet;

    public function display($tpl = null)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->version = ParamsHelper::VERSION;
        $this->params = ParamsHelper::all();
        $this->keySet = $this->params['rustore_public_key'] !== '';

        ToolbarHelper::title(Text::_('COM_ASTROCALC_SETTINGS'), 'cog');
        ToolbarHelper::apply('settings.save');
        ToolbarHelper::preferences('com_astrocalc');

        parent::display($tpl);
    }
}
