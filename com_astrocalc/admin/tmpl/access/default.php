<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$add = Route::_('index.php?option=com_astrocalc&task=access.add');
?>
<p><?php echo Text::_('COM_ASTROCALC_ACCESS_HELP'); ?></p>
<form action="<?php echo $add; ?>" method="post" class="card mb-4">
	<div class="card-body">
		<div class="row">
			<div class="col-md-4 mb-3">
				<label class="form-label" for="code"><?php echo Text::_('COM_ASTROCALC_ACCESS_CODE'); ?></label>
				<input class="form-control" type="text" name="code" id="code" maxlength="64" autocomplete="off" required>
			</div>
			<div class="col-md-4 mb-3">
				<label class="form-label" for="label"><?php echo Text::_('COM_ASTROCALC_ACCESS_LABEL'); ?></label>
				<input class="form-control" type="text" name="label" id="label" maxlength="190">
			</div>
			<div class="col-md-4 mb-3">
				<label class="form-label" for="note"><?php echo Text::_('COM_ASTROCALC_ACCESS_NOTE'); ?></label>
				<input class="form-control" type="text" name="note" id="note" maxlength="500">
			</div>
		</div>
		<div class="form-check mb-3">
			<input class="form-check-input" type="checkbox" name="grant_now" id="grant_now" value="1">
			<label class="form-check-label" for="grant_now"><?php echo Text::_('COM_ASTROCALC_ACCESS_GRANT_NOW'); ?></label>
		</div>
		<button class="btn btn-primary" type="submit"><?php echo Text::_('COM_ASTROCALC_ACCESS_ADD'); ?></button>
	</div>
	<?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if ($this->rows === []) : ?>
	<div class="alert alert-info"><?php echo Text::_('COM_ASTROCALC_ACCESS_EMPTY'); ?></div>
<?php else : ?>
	<div class="table-responsive">
		<table class="table">
			<thead>
				<tr>
					<th><?php echo Text::_('COM_ASTROCALC_ACCESS_CODE'); ?></th>
					<th><?php echo Text::_('COM_ASTROCALC_ACCESS_LABEL'); ?></th>
					<th><?php echo Text::_('COM_ASTROCALC_ACCESS_PLATFORM'); ?></th>
					<th><?php echo Text::_('COM_ASTROCALC_ACCESS_SEEN'); ?></th>
					<th><?php echo Text::_('COM_ASTROCALC_ACCESS_STATE'); ?></th>
					<th><?php echo Text::_('COM_ASTROCALC_ACCESS_NOTE'); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($this->rows as $row) :
                    $full = (int) ($row['full_access'] ?? 0) === 1;
                    $code = (string) $row['device_code'];
                    ?>
					<tr>
						<td><code><?php echo $this->escape($code); ?></code></td>
						<td>
							<?php echo $this->escape((string) $row['label']); ?>
							<div class="small text-muted"><?php echo $this->escape((string) $row['app_version']); ?></div>
						</td>
						<td><?php echo $this->escape((string) $row['platform']); ?></td>
						<td>
							<div><?php echo $this->escape((string) $row['seen']); ?> UTC</div>
							<div class="small text-muted"><?php echo Text::_('COM_ASTROCALC_ACCESS_CREATED'); ?>: <?php echo $this->escape((string) $row['created']); ?></div>
						</td>
						<td>
							<?php if ($full) : ?>
								<span class="badge bg-success"><?php echo Text::_('COM_ASTROCALC_ACCESS_FULL'); ?></span>
							<?php else : ?>
								<span class="badge bg-secondary"><?php echo Text::_('COM_ASTROCALC_ACCESS_FREE'); ?></span>
							<?php endif; ?>
							<?php
                            $owned = array_filter(array_map('trim', explode(',', (string) ($row['sections'] ?? ''))));
                            $paid = [
                                'natal.reading' => 'COM_ASTROCALC_ACCESS_SECTION_NATAL',
                                'horoscope.long' => 'COM_ASTROCALC_ACCESS_SECTION_HORO',
                                'tarot.week' => 'COM_ASTROCALC_ACCESS_SECTION_TAROT',
                                'zodiac.personal' => 'COM_ASTROCALC_ACCESS_SECTION_ZODIAC',
                            ];
                            ?>
							<form action="<?php echo Route::_('index.php?option=com_astrocalc&task=access.sections'); ?>" method="post" class="mt-2">
								<input type="hidden" name="code" value="<?php echo $this->escape($code); ?>">
								<p class="small mb-1"><?php echo Text::_('COM_ASTROCALC_ACCESS_SECTIONS'); ?></p>
								<?php foreach ($paid as $id => $label) : ?>
									<div class="form-check">
										<input class="form-check-input" type="checkbox" name="sections[]" id="sec-<?php echo $this->escape($code . $id); ?>" value="<?php echo $this->escape($id); ?>"<?php echo in_array($id, $owned, true) ? ' checked' : ''; ?>>
										<label class="form-check-label" for="sec-<?php echo $this->escape($code . $id); ?>"><?php echo Text::_($label); ?></label>
									</div>
								<?php endforeach; ?>
								<p class="small text-muted mb-2"><?php echo Text::_('COM_ASTROCALC_ACCESS_FREE_ALWAYS'); ?></p>
								<button class="btn btn-sm btn-outline-primary" type="submit"><?php echo Text::_('COM_ASTROCALC_ACCESS_SAVE_SECTIONS'); ?></button>
								<?php echo HTMLHelper::_('form.token'); ?>
							</form>
						</td>
						<td style="min-width:16rem">
							<form action="<?php echo Route::_('index.php?option=com_astrocalc&task=access.note'); ?>" method="post" class="d-flex gap-2">
								<input type="hidden" name="code" value="<?php echo $this->escape($code); ?>">
								<input class="form-control form-control-sm" type="text" name="note" maxlength="500" value="<?php echo $this->escape((string) $row['note']); ?>">
								<button class="btn btn-sm btn-outline-secondary" type="submit"><?php echo Text::_('COM_ASTROCALC_SAVE'); ?></button>
								<?php echo HTMLHelper::_('form.token'); ?>
							</form>
						</td>
						<td class="text-nowrap">
							<form action="<?php echo Route::_('index.php?option=com_astrocalc&task=access.' . ($full ? 'revoke' : 'grant')); ?>" method="post" class="d-inline">
								<input type="hidden" name="code" value="<?php echo $this->escape($code); ?>">
								<button class="btn btn-sm <?php echo $full ? 'btn-outline-warning' : 'btn-success'; ?>" type="submit">
									<?php echo Text::_($full ? 'COM_ASTROCALC_ACCESS_REVOKE' : 'COM_ASTROCALC_ACCESS_GRANT'); ?>
								</button>
								<?php echo HTMLHelper::_('form.token'); ?>
							</form>
							<form action="<?php echo Route::_('index.php?option=com_astrocalc&task=access.remove'); ?>" method="post" class="d-inline">
								<input type="hidden" name="code" value="<?php echo $this->escape($code); ?>">
								<button class="btn btn-sm btn-outline-danger" type="submit"><?php echo Text::_('COM_ASTROCALC_ACCESS_DELETE'); ?></button>
								<?php echo HTMLHelper::_('form.token'); ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
