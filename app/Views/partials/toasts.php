<div class="toast-zone" id="toasts" aria-live="polite">
<?php foreach (($flash ?? []) as $type => $msg): ?>
  <div class="toast toast--<?= e($type) ?>" data-toast><?= e($msg) ?><button type="button" aria-label="Fermer" data-toast-close>&times;</button></div>
<?php endforeach; ?>
</div>
