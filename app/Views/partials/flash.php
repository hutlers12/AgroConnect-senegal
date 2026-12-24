<?php use App\Core\Flash; ?>
<?php foreach (Flash::pull() as $f): ?>
  <div class="alert alert-<?= e(in_array($f['type'], ['success', 'info', 'warning', 'danger'], true) ? $f['type'] : 'info') ?>" role="alert"><?= e($f['message']) ?></div>
<?php endforeach; ?>
