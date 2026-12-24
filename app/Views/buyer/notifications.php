<div class="agro-head"><h1>Notifications</h1></div>
<section class="agro-panel">
  <?php if (!$notifications): ?><p class="agro-empty">Aucune notification.</p><?php endif; ?>
  <?php foreach ($notifications as $n): ?>
    <div class="agro-note"><strong><?= e($n['sujet']) ?></strong> <small><?= e(format_date($n['cree_le'])) ?></small><?= $n['lu_le'] === null ? ' <span class="agro-pill agro-pill-ok">Nouveau</span>' : '' ?>
      <p><?= e($n['message']) ?></p></div>
  <?php endforeach; ?>
</section>
