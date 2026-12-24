<?php if ($product['photo']): ?>
  <img src="/uploads/<?= e($product['photo']) ?>" alt="" loading="lazy">
<?php else: ?>
  <?= icon('image') ?>
<?php endif; ?>
