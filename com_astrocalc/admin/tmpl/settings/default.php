<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Ermakov\Component\Astrocalc\Administrator\Helper\AccessHelper;

$p = $this->params;
$check = Route::_('index.php?option=com_astrocalc&task=settings.check&' . Session::getFormToken() . '=1');

$yesNo = static function (string $name, string $value): string {
    $html = '<select class="form-select" name="jform[' . $name . ']">';
    foreach (['1' => 'JYES', '0' => 'JNO'] as $option => $key) {
        $selected = $value === $option ? ' selected' : '';
        $html .= '<option value="' . $option . '"' . $selected . '>' . Text::_($key) . '</option>';
    }
    $html .= '</select>';

    return $html;
};
?>
<form action="<?php echo Route::_('index.php?option=com_astrocalc&view=settings'); ?>" method="post" name="adminForm" id="adminForm">
	<div class="row">
		<div class="col-lg-6">
			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_FIELDSET_BASIC'); ?></legend>
				<div class="mb-3">
					<label class="form-label" for="default_lang"><?php echo Text::_('COM_ASTROCALC_DEFAULT_LANG'); ?></label>
					<select class="form-select" name="jform[default_lang]" id="default_lang">
						<?php foreach (['ru' => 'COM_ASTROCALC_LANG_RU', 'uk' => 'COM_ASTROCALC_LANG_UK', 'be' => 'COM_ASTROCALC_LANG_BE', 'en' => 'COM_ASTROCALC_LANG_EN'] as $code => $key) : ?>
							<option value="<?php echo $code; ?>"<?php echo $p['default_lang'] === $code ? ' selected' : ''; ?>><?php echo Text::_($key); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="use_approximation"><?php echo Text::_('COM_ASTROCALC_USE_APPROX'); ?></label>
					<?php echo $yesNo('use_approximation', $p['use_approximation']); ?>
				</div>
			</fieldset>

			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_UPDATE'); ?></legend>
				<p><?php echo Text::_('COM_ASTROCALC_VERSION'); ?>: <strong><?php echo $this->escape($this->version); ?></strong></p>
				<div class="mb-3">
					<label class="form-label" for="update_url"><?php echo Text::_('COM_ASTROCALC_UPDATE_URL'); ?></label>
					<input class="form-control" type="url" name="jform[update_url]" id="update_url" value="<?php echo $this->escape($p['update_url']); ?>">
				</div>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_UPDATE_HELP'); ?></p>
				<ul class="small">
					<li><code>https://cdn.jsdelivr.net/gh/GrafAtRuss/astrocalc@main/updates/astrocalc.xml</code></li>
					<li><code>https://raw.githubusercontent.com/GrafAtRuss/astrocalc/main/updates/astrocalc.xml</code></li>
					<li><code>https://xn----8sbgknpmsdm.xn--p1ai/updates/astrocalc.xml</code></li>
				</ul>
				<p><a class="btn btn-outline-primary" href="<?php echo $check; ?>"><?php echo Text::_('COM_ASTROCALC_CHECK_UPDATE'); ?></a></p>
			</fieldset>

			<fieldset class="options-form mb-3">
				<legend><?php echo Text::_('COM_ASTROCALC_ADS'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_ADS_HELP'); ?></p>
				<div class="mb-3">
					<label class="form-label"><?php echo Text::_('COM_ASTROCALC_ADS_ENABLED'); ?></label>
					<?php echo $yesNo('ads_enabled', $p['ads_enabled']); ?>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ads_network"><?php echo Text::_('COM_ASTROCALC_ADS_NETWORK'); ?></label>
					<select class="form-select" name="jform[ads_network]" id="ads_network">
						<?php foreach (['none' => 'COM_ASTROCALC_NET_NONE', 'yandex' => 'COM_ASTROCALC_NET_YANDEX', 'vk' => 'COM_ASTROCALC_NET_VK', 'mytarget' => 'COM_ASTROCALC_NET_MYTARGET', 'admob' => 'COM_ASTROCALC_NET_ADMOB', 'rustore' => 'COM_ASTROCALC_NET_RUSTORE'] as $code => $key) : ?>
							<option value="<?php echo $code; ?>"<?php echo $p['ads_network'] === $code ? ' selected' : ''; ?>><?php echo Text::_($key); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mb-3">
					<label class="form-label" for="ads_block_id"><?php echo Text::_('COM_ASTROCALC_ADS_BLOCK'); ?></label>
					<input class="form-control" type="text" name="jform[ads_block_id]" id="ads_block_id" value="<?php echo $this->escape($p['ads_block_id']); ?>">
				</div>
				<div class="mb-3">
					<label class="form-label" for="ads_note"><?php echo Text::_('COM_ASTROCALC_ADS_NOTE'); ?></label>
					<textarea class="form-control" name="jform[ads_note]" id="ads_note" rows="3"><?php echo $this->escape($p['ads_note']); ?></textarea>
					<p class="text-muted mb-0"><?php echo Text::_('COM_ASTROCALC_ADS_NOTE_HINT'); ?></p>
				</div>
				<div class="mb-3">
					<label class="form-label"><?php echo Text::_('COM_ASTROCALC_ADS_CONTEXT'); ?></label>
					<?php echo $yesNo('ads_context', $p['ads_context'] ?? '0'); ?>
				</div>
				<div class="mb-3">
					<label class="form-label"><?php echo Text::_('COM_ASTROCALC_ADS_TRANSITION'); ?></label>
					<?php echo $yesNo('ads_transition', $p['ads_transition'] ?? '0'); ?>
				</div>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_ADS_PAGES'); ?></p>
				<?php foreach ([
                    'ads_page_natal' => 'COM_ASTROCALC_ADS_PAGE_NATAL',
                    'ads_page_character' => 'COM_ASTROCALC_ADS_PAGE_CHARACTER',
                    'ads_page_horoscope' => 'COM_ASTROCALC_ADS_PAGE_HOROSCOPE',
                    'ads_page_bio' => 'COM_ASTROCALC_ADS_PAGE_BIO',
                    'ads_page_tarot' => 'COM_ASTROCALC_ADS_PAGE_TAROT',
                    'ads_page_zodiac' => 'COM_ASTROCALC_ADS_PAGE_ZODIAC',
                    'ads_page_profile' => 'COM_ASTROCALC_ADS_PAGE_PROFILE',
                ] as $name => $key) : ?>
					<div class="mb-3">
						<label class="form-label"><?php echo Text::_($key); ?></label>
						<?php echo $yesNo($name, $p[$name] ?? '0'); ?>
					</div>
				<?php endforeach; ?>
			</fieldset>
		</div>
		<div class="col-lg-6">
			<fieldset class="options-form">
				<legend><?php echo Text::_('COM_ASTROCALC_RUSTORE'); ?></legend>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_RS_HELP'); ?></p>
				<div class="mb-3">
					<label class="form-label"><?php echo Text::_('COM_ASTROCALC_RS_ENABLED'); ?></label>
					<?php echo $yesNo('rustore_enabled', $p['rustore_enabled']); ?>
				</div>
				<div class="mb-3">
					<label class="form-label" for="rustore_app_id"><?php echo Text::_('COM_ASTROCALC_RS_APP_ID'); ?></label>
					<input class="form-control" type="text" name="jform[rustore_app_id]" id="rustore_app_id" value="<?php echo $this->escape($p['rustore_app_id']); ?>">
				</div>
				<div class="mb-3">
					<label class="form-label" for="rustore_package"><?php echo Text::_('COM_ASTROCALC_RS_PACKAGE'); ?></label>
					<input class="form-control" type="text" name="jform[rustore_package]" id="rustore_package" value="<?php echo $this->escape($p['rustore_package']); ?>">
				</div>
				<div class="mb-3">
					<label class="form-label" for="rustore_company_id"><?php echo Text::_('COM_ASTROCALC_RS_COMPANY'); ?></label>
					<input class="form-control" type="text" name="jform[rustore_company_id]" id="rustore_company_id" value="<?php echo $this->escape($p['rustore_company_id']); ?>">
				</div>
				<div class="mb-3">
					<label class="form-label" for="rustore_deeplink"><?php echo Text::_('COM_ASTROCALC_RS_DEEPLINK'); ?></label>
					<input class="form-control" type="text" name="jform[rustore_deeplink]" id="rustore_deeplink" value="<?php echo $this->escape($p['rustore_deeplink']); ?>">
				</div>
				<div class="mb-3">
					<label class="form-label" for="rustore_products"><?php echo Text::_('COM_ASTROCALC_RS_PRODUCTS'); ?></label>
					<textarea class="form-control" name="jform[rustore_products]" id="rustore_products" rows="5"><?php echo $this->escape($p['rustore_products']); ?></textarea>
				</div>
				<div class="mb-3">
					<label class="form-label" for="rustore_public_key"><?php echo Text::_('COM_ASTROCALC_RS_KEY'); ?></label>
					<textarea class="form-control" name="jform[rustore_public_key]" id="rustore_public_key" rows="5"><?php echo $this->escape($p['rustore_public_key']); ?></textarea>
					<p class="text-muted mb-0"><?php echo $this->keySet ? Text::_('COM_ASTROCALC_KEY_SET') : Text::_('COM_ASTROCALC_KEY_EMPTY'); ?></p>
				</div>
			</fieldset>
		</div>
	</div>
	<fieldset class="options-form mt-3">
		<legend><?php echo Text::_('COM_ASTROCALC_GATES'); ?></legend>
		<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_GATES_HELP'); ?></p>
		<?php foreach (AccessHelper::catalog() as $group => $items) : ?>
			<h3 class="h5 mt-3"><?php echo Text::_($group); ?></h3>
			<div class="row">
				<?php foreach ($items as $id => $label) :
                    $name = AccessHelper::gateParam($id);
                    $value = (string) ($p[$name] ?? (AccessHelper::GATE_DEFAULT[$id] ?? '1'));
                    ?>
					<div class="col-md-6 mb-3">
						<label class="form-label" for="<?php echo $this->escape($name); ?>"><?php echo Text::_($label); ?></label>
						<select class="form-select" name="jform[<?php echo $this->escape($name); ?>]" id="<?php echo $this->escape($name); ?>">
							<option value="0"<?php echo $value === '0' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_GATE_OPEN'); ?></option>
							<option value="1"<?php echo $value !== '0' ? ' selected' : ''; ?>><?php echo Text::_('COM_ASTROCALC_GATE_CLOSED'); ?></option>
						</select>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</fieldset>
	<input type="hidden" name="task" value="">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
