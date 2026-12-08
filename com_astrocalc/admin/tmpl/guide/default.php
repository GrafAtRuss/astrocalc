<?php

defined('_JEXEC') or die;
?>
<?php foreach ($this->sections as $section) : ?>
	<div class="card mb-3">
		<div class="card-body">
			<h2 class="card-title"><?php echo $this->escape($section['title']); ?></h2>
			<?php foreach (preg_split("/\n\s*\n/", $section['body']) as $paragraph) : ?>
				<?php if (trim($paragraph) !== '') : ?>
					<p><?php echo nl2br($this->escape(trim($paragraph)), false); ?></p>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
	</div>
<?php endforeach; ?>
