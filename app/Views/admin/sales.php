<div class="agro-head"><h1>Ventes</h1></div>
<div class="agro-stats">
  <div class="agro-stat"><?= icon('cash-stack') ?><span>Ventes de produits</span><strong><?= e(format_fcfa($summary['ventes'])) ?></strong></div>
  <div class="agro-stat"><?= icon('percent') ?><span>Commission</span><strong><?= e(format_fcfa($summary['commission'])) ?></strong></div>
  <div class="agro-stat"><?= icon('truck') ?><span>Frais de livraison</span><strong><?= e(format_fcfa($summary['livraison'])) ?></strong></div>
  <div class="agro-stat"><?= icon('receipt') ?><span>Commandes payées</span><strong><?= e(format_int($summary['commandes'])) ?></strong><small><?= e(format_int($summary['acheteurs'])) ?> acheteur<?= $summary['acheteurs'] > 1 ? 's' : '' ?></small></div>
</div>
<?php $chartTitle = 'Ventes de la plateforme'; $chartUrl = '/admin/ventes'; include __DIR__ . '/../partials/chart.php'; ?>
<div class="agro-thirds">
  <?php foreach ($rankings as $label => $rows): ?>
    <section class="agro-panel"><div class="agro-panel-head"><h2><?= e($label) ?></h2></div>
      <?php if (!$rows): ?><p class="agro-empty">Aucune vente sur cette période.</p><?php endif; ?>
      <?php foreach ($rows as $r): ?><div class="agro-row"><span class="agro-row-text"><strong><?= e($r['nom']) ?></strong></span><span class="agro-num"><?= e(format_fcfa((int) $r['montant'])) ?></span></div><?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</div>
<p class="agro-hint">Les commandes annulées ou en litige ne sont pas comptées.</p>
