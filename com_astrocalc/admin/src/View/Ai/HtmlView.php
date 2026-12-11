<?php

namespace Ermakov\Component\Astrocalc\Administrator\View\Ai;

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\AiCatalog;
use Ermakov\Component\Astrocalc\Administrator\Helper\AiClient;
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
    public $modelNote = '';

    public function display($tpl = null)
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user || !$user->authorise('core.manage', 'com_astrocalc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->params = ParamsHelper::all();
        $models = [];
        $live = null;

        if (trim((string) ($this->params['ai_gigachat_key'] ?? '')) !== '') {
            $listed = AiClient::gigachatModelIds(AiCatalog::runtime());

            if (!empty($listed['ok']) && is_array($listed['ids'] ?? null) && $listed['ids'] !== []) {
                $live = $listed['ids'];
            }
        }

        foreach (AiCatalog::PROVIDERS as $provider) {
            $catalog = AiCatalog::models($provider);

            if ($provider === 'gigachat' && is_array($live)) {
                $seen = [];

                foreach ($catalog as $id => $label) {
                    if (in_array($id, $live, true)) {
                        $models[$provider][] = ['id' => $id, 'label' => Text::_($label)];
                        $seen[$id] = true;
                    }
                }

                foreach ($live as $id) {
                    if (!isset($seen[$id])) {
                        $models[$provider][] = ['id' => $id, 'label' => $id];
                    }
                }

                $missing = [];

                foreach (['natal', 'horoscope'] as $section) {
                    if (($this->params['ai_' . $section . '_provider'] ?? '') !== 'gigachat') {
                        continue;
                    }

                    $current = (string) ($this->params['ai_' . $section . '_model'] ?? '');

                    if ($current !== '' && !in_array($current, $live, true)) {
                        $missing[] = $current;
                    }
                }

                if ($missing !== []) {
                    $this->modelNote = Text::sprintf(
                        'COM_ASTROCALC_AI_MODEL_PAGE',
                        implode(', ', array_values(array_unique($missing))),
                        implode(', ', $live)
                    );
                }
            } else {
                foreach ($catalog as $id => $label) {
                    $models[$provider][] = ['id' => $id, 'label' => Text::_($label)];
                }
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
