<div class="agro-head"><h1>Producteurs partenaires</h1></div>
<div class="agro-cols">
  <section class="agro-panel">
    <?php if (!$producers): ?><p class="agro-empty">Aucun producteur pour le moment.</p><?php endif; ?>
    <?php foreach ($producers as $p): ?>
      <a class="agro-row" href="/acheteur/marche?producteur=<?= (int) $p['id'] ?>">
        <span class="agro-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['nom'], 0, 1))) ?></span>
        <span class="agro-row-text"><strong><?= e($p['nom']) ?></strong><span><?= e($p['region']) ?>, <?= e($p['commune']) ?>. <?= e($p['cultures']) ?></span></span>
        <?php if ($p['note'] !== null): ?><span class="agro-num"><?= icon('star-fill') ?> <?= e(format_rating($p['note'])) ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </section>
  <section class="agro-panel"><div class="agro-panel-head"><h2>Par région</h2></div><?php include __DIR__ . '/../partials/map.php'; ?></section>
</div>
