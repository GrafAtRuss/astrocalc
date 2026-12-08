<?php

namespace Ermakov\Component\Astrocalc\Administrator\View\Guide;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\LangHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\Library;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    public $sections = [];

    public function display($tpl = null)
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $lang = LangHelper::normalize($app->getLanguage()->getTag());
        $this->sections = [];

        foreach (Library::load('guide')['sections'] ?? [] as $section) {
            $this->sections[] = [
                'title' => Library::lang($section['title'] ?? [], $lang),
                'body' => Library::lang($section['body'] ?? [], $lang),
            ];
        }

        ToolbarHelper::title(Text::_('COM_ASTROCALC_GUIDE'), 'book');
        ToolbarHelper::preferences('com_astrocalc');
        parent::display($tpl);
    }
}
