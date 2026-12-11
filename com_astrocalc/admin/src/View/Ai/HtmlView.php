<?php

namespace Ermakov\Component\Astrocalc\Administrator\View\Ai;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\AiCatalog;
use Ermakov\Component\Astrocalc\Administrator\Helper\HoroscopeHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\LangHelper;
use Ermakov\Component\Astrocalc\Administrator\Helper\ParamsHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;

class HtmlView extends BaseHtmlView
{
    public $params;
    public $modelsJson;
    public $languages;
    public $cronUrl;
    public $periods;

    public function display($tpl = null)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->params = ParamsHelper::all();
        $models = [];

        foreach (AiCatalog::PROVIDERS as $provider) {
            foreach (AiCatalog::models($provider) as $id => $label) {
                $models[$provider][] = ['id' => $id, 'label' => Text::_($label)];
            }
        }

        $this->modelsJson = json_encode($models, JSON_UNESCAPED_UNICODE);
        $this->languages = LangHelper::installed();
        $this->cronUrl = Uri::root() . 'api/index.php/v1/astrocalc/cron';
        $this->periods = HoroscopeHelper::PERIODS;

        ToolbarHelper::title(Text::_('COM_ASTROCALC_AI_TITLE'), 'comments');
        ToolbarHelper::apply('ai.save');

        parent::display($tpl);
    }
}
