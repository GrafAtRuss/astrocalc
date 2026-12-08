<?php

defined('_JEXEC') or die;

use Ermakov\Component\Astrocalc\Administrator\Helper\LangHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$f = $this->form;
$endpoints = [
    'natal' => 'COM_ASTROCALC_EP_NATAL',
    'psychomatrix' => 'COM_ASTROCALC_EP_MATRIX',
    'horoscope' => 'COM_ASTROCALC_EP_HORO',
    'biorhythm' => 'COM_ASTROCALC_EP_BIO',
    'tarot_day' => 'COM_ASTROCALC_EP_TAROT_DAY',
    'tarot_week' => 'COM_ASTROCALC_EP_TAROT_WEEK',
    'access' => 'COM_ASTROCALC_EP_ACCESS',
];
?>
<p><?php echo Text::_('COM_ASTROCALC_API_HELP'); ?></p>
<form action="<?php echo Route::_('index.php?option=com_astrocalc&view=apitest'); ?>" method="post" class="mb-4">
	<div class="row">
		<div class="col-md-4 mb-3">
			<label class="form-label" for="endpoint"><?php echo Text::_('COM_ASTROCALC_ENDPOINT'); ?></label>
			<select class="form-select" name="endpoint" id="endpoint">
				<?php foreach ($endpoints as $code => $key) : ?>
					<option value="<?php echo $code; ?>"<?php echo $f['endpoint'] === $code ? ' selected' : ''; ?>><?php echo Text::_($key); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-2 mb-3">
			<label class="form-label" for="lang"><?php echo Text::_('COM_ASTROCALC_LANG'); ?></label>
			<select class="form-select" name="lang" id="lang">
				<?php foreach (LangHelper::CODES as $code) : ?>
					<option value="<?php echo $code; ?>"<?php echo $f['lang'] === $code ? ' selected' : ''; ?>><?php echo $this->escape($code); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="birth_date"><?php echo Text::_('COM_ASTROCALC_BIRTH_DATE'); ?></label>
			<input class="form-control" type="date" name="birth_date" id="birth_date" value="<?php echo $this->escape($f['birth_date']); ?>">
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="birth_time"><?php echo Text::_('COM_ASTROCALC_BIRTH_TIME'); ?></label>
			<input class="form-control" type="text" name="birth_time" id="birth_time" value="<?php echo $this->escape($f['birth_time']); ?>">
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="timezone"><?php echo Text::_('COM_ASTROCALC_TZ'); ?></label>
			<input class="form-control" type="text" name="timezone" id="timezone" value="<?php echo $this->escape($f['timezone']); ?>">
		</div>
		<div class="col-md-2 mb-3">
			<label class="form-label" for="latitude"><?php echo Text::_('COM_ASTROCALC_LAT'); ?></label>
			<input class="form-control" type="text" name="latitude" id="latitude" value="<?php echo $this->escape($f['latitude']); ?>">
		</div>
		<div class="col-md-2 mb-3">
			<label class="form-label" for="longitude"><?php echo Text::_('COM_ASTROCALC_LON'); ?></label>
			<input class="form-control" type="text" name="longitude" id="longitude" value="<?php echo $this->escape($f['longitude']); ?>">
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="period"><?php echo Text::_('COM_ASTROCALC_PERIOD'); ?></label>
			<select class="form-select" name="period" id="period">
				<?php foreach ($this->periods as $code => $label) : ?>
					<option value="<?php echo $this->escape($code); ?>"<?php echo $f['period'] === $code ? ' selected' : ''; ?>><?php echo $this->escape($label); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="user_key"><?php echo Text::_('COM_ASTROCALC_USER_KEY'); ?></label>
			<input class="form-control" type="text" name="user_key" id="user_key" value="<?php echo $this->escape($f['user_key']); ?>">
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="device_code"><?php echo Text::_('COM_ASTROCALC_DEVICE_CODE'); ?></label>
			<input class="form-control" type="text" name="device_code" id="device_code" value="<?php echo $this->escape($f['device_code']); ?>">
		</div>
		<div class="col-md-3 mb-3">
			<label class="form-label" for="on_date"><?php echo Text::_('COM_ASTROCALC_ON_DATE'); ?></label>
			<input class="form-control" type="date" name="on_date" id="on_date" value="<?php echo $this->escape($f['on_date']); ?>">
		</div>
		<div class="col-md-2 mb-3 d-flex align-items-end">
			<button class="btn btn-primary" type="submit"><?php echo Text::_('COM_ASTROCALC_RUN'); ?></button>
		</div>
	</div>
	<?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if (is_array($this->result)) : ?>
	<style>
		[data-color-scheme="dark"] pre.bg-light,
		[data-bs-theme="dark"] pre.bg-light,
		body.dark pre.bg-light {
			background-color: #000 !important;
			color: #f2f2f2 !important;
			border-color: #2a2a2a !important;
		}
		@media (prefers-color-scheme: dark) {
			html[data-color-scheme="os"] pre.bg-light,
			html[data-bs-theme="auto"] pre.bg-light {
				background-color: #000 !important;
				color: #f2f2f2 !important;
				border-color: #2a2a2a !important;
			}
		}
	</style>
	<h3><?php echo Text::_('COM_ASTROCALC_RESULT'); ?></h3>
	<?php if (!empty($this->result['lock'])) : ?>
		<div class="alert alert-info"><?php echo $this->escape($this->result['lock']); ?></div>
	<?php endif; ?>
	<?php if (!empty($this->result['error'])) : ?>
		<div class="alert alert-warning"><?php echo $this->escape($this->result['error']); ?></div>
	<?php endif; ?>
	<?php if (!empty($this->result['reading'])) : ?>
		<div class="card mb-3"><div class="card-body"><?php echo nl2br($this->escape($this->result['reading']), false); ?></div></div>
	<?php endif; ?>
	<?php if (!empty($this->result['summary'])) : ?>
		<div class="card mb-3"><div class="card-body">
			<p><?php echo $this->escape($this->result['summary']); ?></p>
			<?php foreach ($this->result['cycles'] ?? [] as $cycle) : ?>
				<p><strong><?php echo $this->escape($cycle['title']); ?>: <?php echo (int) $cycle['percent']; ?></strong><br><?php echo $this->escape($cycle['description']); ?></p>
			<?php endforeach; ?>
		</div></div>
	<?php endif; ?>
	<?php if (!empty($this->result['card'])) : ?>
		<div class="card mb-3"><div class="card-body">
			<h3><?php echo $this->escape($this->result['card']['name']); ?> — <?php echo $this->escape($this->result['card']['orientation']); ?></h3>
			<p class="mb-0"><?php echo nl2br($this->escape($this->result['card']['description']), false); ?></p>
		</div></div>
	<?php endif; ?>
	<?php if (!empty($this->result['spread'])) : ?>
		<?php foreach ($this->result['spread'] as $card) : ?>
			<div class="card mb-3"><div class="card-body">
				<h3><?php echo $this->escape($card['position_name']); ?>: <?php echo $this->escape($card['name']); ?></h3>
				<p class="text-muted"><?php echo $this->escape($card['orientation']); ?></p>
				<p class="mb-0"><?php echo nl2br($this->escape($card['description']), false); ?></p>
			</div></div>
		<?php endforeach; ?>
	<?php endif; ?>
	<?php if (!empty($this->result['character'])) : ?>
		<div class="card mb-3"><div class="card-body"><?php echo nl2br($this->escape($this->result['character']), false); ?></div></div>
	<?php endif; ?>
	<?php if (!empty($this->result['categories']) && is_array($this->result['categories'])) : ?>
		<?php foreach ($this->result['categories'] as $category) : ?>
			<div class="card mb-3"><div class="card-body">
				<h3><?php echo $this->escape($category['title'] ?? ''); ?> — <?php echo (int) ($category['score'] ?? 0); ?> / 10</h3>
				<p class="mb-0"><?php echo nl2br($this->escape($category['text'] ?? ''), false); ?></p>
			</div></div>
		<?php endforeach; ?>
	<?php elseif (!empty($this->result['horoscope'])) : ?>
		<div class="card mb-3"><div class="card-body">
			<p><strong><?php echo $this->escape($this->result['sign_name'] ?? ''); ?></strong> — <?php echo $this->escape($this->result['period_name'] ?? ''); ?></p>
			<p class="mb-0"><?php echo nl2br($this->escape($this->result['horoscope']), false); ?></p>
		</div></div>
	<?php endif; ?>
	<?php if (!empty($this->result['planets']) && is_array($this->result['planets'])) : ?>
		<p><?php echo $this->escape($this->result['note'] ?? ''); ?></p>
		<table class="table">
			<thead><tr><th></th><th></th><th>°</th><th></th></tr></thead>
			<tbody>
				<?php if (!empty($this->result['ascendant'])) : ?>
					<tr>
						<td>Asc</td>
						<td><?php echo $this->escape($this->result['ascendant']['sign_name']); ?></td>
						<td><?php echo $this->escape((string) $this->result['ascendant']['degree']); ?></td>
						<td><?php echo $this->escape($this->result['ascendant']['house_name'] ?? ''); ?></td>
					</tr>
					<?php if (!empty($this->result['ascendant']['description'])) : ?>
						<tr><td colspan="4"><?php echo nl2br($this->escape($this->result['ascendant']['description']), false); ?></td></tr>
					<?php endif; ?>
				<?php endif; ?>
				<?php foreach ($this->result['planets'] as $planet) : ?>
					<tr>
						<td><?php echo $this->escape($planet['body_name']); ?></td>
						<td><?php echo $this->escape($planet['sign_name']); ?></td>
						<td><?php echo $this->escape((string) $planet['degree']); ?></td>
						<td><?php echo $this->escape($planet['house_name'] ?? ''); ?></td>
					</tr>
					<?php if (!empty($planet['description'])) : ?>
						<tr><td colspan="4"><?php echo nl2br($this->escape($planet['description']), false); ?></td></tr>
					<?php endif; ?>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<pre class="p-3 bg-light border"><?php echo $this->escape(json_encode($this->result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)); ?></pre>
<?php endif; ?>
