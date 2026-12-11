<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Ermakov\Component\Astrocalc\Administrator\Helper\AiCatalog;

$p = $this->params;
$cronLink = $this->cronUrl;

if ($p['ai_cron_secret'] !== '') {
    $cronLink .= '?secret=' . rawurlencode($p['ai_cron_secret']);
}

$yesNo = static function (string $name, string $value): string {
    $html = '<select class="form-select" name="jform[' . $name . ']" id="' . $name . '">';

    foreach (['1' => 'JYES', '0' => 'JNO'] as $option => $key) {
        $html .= '<option value="' . $option . '"' . ($value === $option ? ' selected' : '') . '>' . Text::_($key) . '</option>';
    }

    $html .= '</select>';

    return $html;
};

$names = [];

foreach ($this->languages as $language) {
    $names[] = $language['name'] . ' (' . $language['code'] . ')';
}
?>
<form action="<?php echo Route::_('index.php?option=com_astrocalc&view=ai'); ?>" method="post" name="adminForm" id="adminForm" class="astrocalc-ai">
	<?php if ($this->modelNote !== '') : ?>
		<div class="alert alert-warning"><?php echo $this->escape($this->modelNote); ?></div>
	<?php endif; ?>
	<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_HELP'); ?></p>
	<div class="row">
		<div class="col-lg-6">
			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_TITLE'); ?></legend>
				<div class="mb-3">
					<label class="form-label" for="ai_enabled"><?php echo Text::_('COM_ASTROCALC_AI_ENABLED'); ?></label>
					<?php echo $yesNo('ai_enabled', $p['ai_enabled']); ?>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_concurrency"><?php echo Text::_('COM_ASTROCALC_AI_CONCURRENCY'); ?></label>
					<select class="form-select" name="jform[ai_concurrency]" id="ai_concurrency">
						<?php for ($i = 1; $i <= 8; $i++) : ?>
							<option value="<?php echo $i; ?>"<?php echo (int) $p['ai_concurrency'] === $i ? ' selected' : ''; ?>><?php echo $i; ?></option>
						<?php endfor; ?>
					</select>
					<div class="form-text"><?php echo Text::_('COM_ASTROCALC_AI_CONCURRENCY_HELP'); ?></div>
				</div>
			</fieldset>

			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_GIGACHAT'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_GIGACHAT_HELP'); ?></p>
				<div class="mb-3">
					<label class="form-label" for="ai_gigachat_key"><?php echo Text::_('COM_ASTROCALC_AI_KEY'); ?></label>
					<input class="form-control" type="password" name="jform[ai_gigachat_key]" id="ai_gigachat_key" value="<?php echo $this->escape($p['ai_gigachat_key']); ?>" autocomplete="off">
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_gigachat_scope"><?php echo Text::_('COM_ASTROCALC_AI_SCOPE'); ?></label>
					<select class="form-select" name="jform[ai_gigachat_scope]" id="ai_gigachat_scope">
						<?php foreach (AiCatalog::scopes() as $scope => $label) : ?>
							<option value="<?php echo $this->escape($scope); ?>"<?php echo $p['ai_gigachat_scope'] === $scope ? ' selected' : ''; ?>><?php echo Text::_($label); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_gigachat_verify"><?php echo Text::_('COM_ASTROCALC_AI_VERIFY'); ?></label>
					<?php echo $yesNo('ai_gigachat_verify', $p['ai_gigachat_verify']); ?>
					<div class="form-text"><?php echo Text::_('COM_ASTROCALC_AI_VERIFY_HELP'); ?></div>
				</div>
				<p><button type="button" class="btn btn-outline-primary" onclick="document.getElementById('ai_which').value='gigachat'; Joomla.submitbutton('ai.test');"><?php echo Text::_('COM_ASTROCALC_AI_TEST'); ?></button></p>
			</fieldset>

			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_YANDEX'); ?></legend>
				<div class="mb-3">
					<label class="form-label" for="ai_yandex_key"><?php echo Text::_('COM_ASTROCALC_AI_YANDEX_KEY'); ?></label>
					<input class="form-control" type="password" name="jform[ai_yandex_key]" id="ai_yandex_key" value="<?php echo $this->escape($p['ai_yandex_key']); ?>" autocomplete="off">
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_yandex_folder"><?php echo Text::_('COM_ASTROCALC_AI_YANDEX_FOLDER'); ?></label>
					<input class="form-control" type="text" name="jform[ai_yandex_folder]" id="ai_yandex_folder" value="<?php echo $this->escape($p['ai_yandex_folder']); ?>">
				</div>
				<p><button type="button" class="btn btn-outline-primary" onclick="document.getElementById('ai_which').value='yandex'; Joomla.submitbutton('ai.test');"><?php echo Text::_('COM_ASTROCALC_AI_TEST'); ?></button></p>
			</fieldset>
		</div>
		<div class="col-lg-6">
			<fieldset class="options-form mb-3" data-ai-pair data-models="<?php echo $this->escape($this->modelsJson); ?>">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_NATAL'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_NATAL_HELP'); ?></p>
				<div class="mb-3">
					<label class="form-label" for="ai_natal_provider"><?php echo Text::_('COM_ASTROCALC_AI_PROVIDER'); ?></label>
					<select class="form-select" name="jform[ai_natal_provider]" id="ai_natal_provider" data-ai-provider>
						<option value="gigachat"<?php echo $p['ai_natal_provider'] === 'gigachat' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_AI_PROVIDER_GIGACHAT'); ?></option>
						<option value="yandex"<?php echo $p['ai_natal_provider'] === 'yandex' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_AI_PROVIDER_YANDEX'); ?></option>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_natal_model"><?php echo Text::_('COM_ASTROCALC_AI_MODEL'); ?></label>
					<select class="form-select" name="jform[ai_natal_model]" id="ai_natal_model" data-ai-model data-current="<?php echo $this->escape($p['ai_natal_model']); ?>"></select>
				</div>
			</fieldset>

			<fieldset class="options-form mb-3" data-ai-pair data-models="<?php echo $this->escape($this->modelsJson); ?>">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_HOROSCOPE'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_HOROSCOPE_HELP'); ?></p>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_LANGS'); ?> <?php echo $this->escape(implode(', ', $names)); ?></p>
				<div class="mb-3">
					<label class="form-label" for="ai_horoscope_provider"><?php echo Text::_('COM_ASTROCALC_AI_PROVIDER'); ?></label>
					<select class="form-select" name="jform[ai_horoscope_provider]" id="ai_horoscope_provider" data-ai-provider>
						<option value="gigachat"<?php echo $p['ai_horoscope_provider'] === 'gigachat' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_AI_PROVIDER_GIGACHAT'); ?></option>
						<option value="yandex"<?php echo $p['ai_horoscope_provider'] === 'yandex' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_AI_PROVIDER_YANDEX'); ?></option>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_horoscope_model"><?php echo Text::_('COM_ASTROCALC_AI_MODEL'); ?></label>
					<select class="form-select" name="jform[ai_horoscope_model]" id="ai_horoscope_model" data-ai-model data-current="<?php echo $this->escape($p['ai_horoscope_model']); ?>"></select>
				</div>
			</fieldset>

			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_CRON'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_CRON_HELP'); ?></p>
				<p><code><?php echo $this->escape($cronLink); ?></code></p>
				<div class="mb-3">
					<label class="form-label" for="ai_cron_secret"><?php echo Text::_('COM_ASTROCALC_AI_SECRET'); ?></label>
					<input class="form-control" type="text" name="jform[ai_cron_secret]" id="ai_cron_secret" value="<?php echo $this->escape($p['ai_cron_secret']); ?>">
				</div>
			</fieldset>

			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_AI_MANUAL'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_AI_MANUAL_HELP'); ?></p>
				<div class="mb-3">
					<label class="form-label" for="ai_manual_period"><?php echo Text::_('COM_ASTROCALC_AI_PERIOD'); ?></label>
					<select class="form-select" name="jform[ai_manual_period]" id="ai_manual_period">
						<?php foreach ($this->periods as $period) : ?>
							<option value="<?php echo $this->escape($period); ?>"<?php echo $period === 'today' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_AI_P_' . strtoupper($period)); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ai_rewrite"><?php echo Text::_('COM_ASTROCALC_AI_REWRITE'); ?></label>
					<select class="form-select" name="jform[ai_rewrite]" id="ai_rewrite">
						<option value="0" selected><?php echo Text::_('JNO'); ?></option>
						<option value="1"><?php echo Text::_('JYES'); ?></option>
					</select>
				</div>
				<p><button type="button" class="btn btn-primary" onclick="Joomla.submitbutton('ai.horoscope');"><?php echo Text::_('COM_ASTROCALC_AI_RUN'); ?></button></p>
			</fieldset>
		</div>
	</div>
	<input type="hidden" name="task" value="">
	<input type="hidden" name="ai_which" id="ai_which" value="gigachat">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
<script>
document.querySelectorAll('[data-ai-pair]').forEach(function (pair) {
  var provider = pair.querySelector('[data-ai-provider]');
  var model = pair.querySelector('[data-ai-model]');
  var lists = {};
  try { lists = JSON.parse(pair.getAttribute('data-models') || '{}'); } catch (e) { lists = {}; }
  function fill() {
    var items = lists[provider.value] || [];
    var current = model.getAttribute('data-current') || model.value;
    model.innerHTML = '';
    items.forEach(function (item) {
      var option = document.createElement('option');
      option.value = item.id;
      option.textContent = item.label;
      if (item.id === current) option.selected = true;
      model.appendChild(option);
    });
    if (model.value === '' && items[0]) model.value = items[0].id;
  }
  provider.addEventListener('change', function () {
    model.setAttribute('data-current', '');
    fill();
  });
  fill();
});
</script>
