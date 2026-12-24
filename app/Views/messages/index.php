<div class="agro-head"><h1>Messages</h1></div>
<section class="agro-panel">
  <?php if (!$conversations): ?><p class="agro-empty"><?= e($empty) ?></p><?php endif; ?>
  <?php foreach ($conversations as $c): ?>
    <a class="agro-row" href="<?= e($base) ?>/<?= (int) $c['id'] ?>#fin">
      <span class="agro-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($c['nom'], 0, 1))) ?></span>
      <span class="agro-row-text"><strong><?= e($c['nom']) ?></strong><span class="agro-cut"><?= e($c['texte']) ?></span></span>
      <span class="agro-row-end"><small class="text-muted"><?= e(format_date($c['cree_le'])) ?></small><?php if ($c['non_lus'] > 0): ?><span class="agro-count"><?= (int) $c['non_lus'] ?></span><?php endif; ?></span></a>
  <?php endforeach; ?>
</section>
