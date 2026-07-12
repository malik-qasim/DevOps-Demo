<?php $message = flash(); ?>
<?php if ($message): ?>
    <div class="flash"><?= e($message) ?></div>
<?php endif; ?>
