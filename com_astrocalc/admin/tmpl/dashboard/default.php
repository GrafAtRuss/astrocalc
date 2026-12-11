<?php

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$params = $this->params;
?>
<div class="row">
	<div class="col-lg-8">
		<div class="card mb-3">
			<div class="card-body">
				<h2 class="card-title"><?php echo Text::_('COM_ASTROCALC'); ?></h2>
				<p><?php echo Text::_('COM_ASTROCALC_INTRO'); ?></p>
				<p>
					<?php echo Text::_('COM_ASTROCALC_VERSION'); ?>:
					<strong><?php echo $this->escape($this->version); ?></strong>
				</p>
				<p>
					<a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_astrocalc&view=settings'); ?>">
						<?php echo Text::_('COM_ASTROCALC_OPEN_SETTINGS'); ?>
					</a>
					<a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_astrocalc&view=ai'); ?>">
						<?php echo Text::_('COM_ASTROCALC_AI'); ?>
					</a>
					<a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_astrocalc&view=apitest'); ?>">
						<?php echo Text::_('COM_ASTROCALC_OPEN_TEST'); ?>
					</a>
					<a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_astrocalc&view=access'); ?>">
						<?php echo Text::_('COM_ASTROCALC_OPEN_ACCESS'); ?>
					</a>
					<a class="btn btn-outline-secondary" href="<?php echo Route::_('index.php?option=com_astrocalc&view=guide'); ?>">
						<?php echo Text::_('COM_ASTROCALC_OPEN_GUIDE'); ?>
					</a>
				</p>
			</div>
		</div>
		<div class="card">
			<div class="card-body">
				<h3><?php echo Text::_('COM_ASTROCALC_ENDPOINTS'); ?></h3>
				<p class="text-muted"><?php echo Text::_('COM_ASTROCALC_TOKEN_HINT'); ?></p>
				<table class="table">
					<thead>
						<tr>
							<th><?php echo Text::_('COM_ASTROCALC_ENDPOINT'); ?></th>
							<th>URL</th>
						</tr>
					</thead>
					<tbody>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_NATAL'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/natal</code></td>
						</tr>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_MATRIX'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/psychomatrix</code></td>
						</tr>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_HORO'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/horoscope</code></td>
						</tr>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_BIO'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/biorhythm</code></td>
						</tr>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_TAROT_DAY'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/tarot/day</code></td>
						</tr>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_TAROT_WEEK'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/tarot/week</code></td>
						</tr>
						<tr>
							<td><?php echo Text::_('COM_ASTROCALC_EP_ACCESS'); ?></td>
							<td><code>POST/GET /api/index.php/v1/astrocalc/access</code></td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>
	</div>
	<div class="col-lg-4">
		<div class="card">
			<div class="card-body">
				<p><?php echo Text::_('COM_ASTROCALC_DEFAULT_LANG'); ?>: <strong><?php echo $this->escape($params['default_lang']); ?></strong></p>
				<p><?php echo Text::_('COM_ASTROCALC_ADS_ENABLED'); ?>: <strong><?php echo $params['ads_enabled'] === '1' ? Text::_('JYES') : Text::_('JNO'); ?></strong></p>
				<p><?php echo Text::_('COM_ASTROCALC_AI_ENABLED'); ?>: <strong><?php echo ($params['ai_enabled'] ?? '0') === '1' ? Text::_('JYES') : Text::_('JNO'); ?></strong></p>
				<p><?php echo Text::_('COM_ASTROCALC_RS_ENABLED'); ?>: <strong><?php echo $params['rustore_enabled'] === '1' ? Text::_('JYES') : Text::_('JNO'); ?></strong></p>
				<p class="mb-0"><?php echo Text::_('COM_ASTROCALC_UPDATE_URL'); ?>:<br><code><?php echo $this->escape($params['update_url']); ?></code></p>
			</div>
		</div>
	</div>
</div>
