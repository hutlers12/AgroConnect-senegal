<div class="agro-head"><h1>Tableau de bord</h1></div>

<?php if ($producers['en_attente'] > 0): ?>
  <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2">
    <span><strong><?= (int) $producers['en_attente'] ?></strong>
      producteur<?= $producers['en_attente'] > 1 ? 's attendent' : ' attend' ?> votre validation.</span>
    <a class="btn btn-primary btn-sm" href="/admin/producteurs">Examiner</a>
  </div>
<?php endif; ?>

<div class="agro-stats">
  <div class="agro-stat"><?= icon('cash-stack') ?><span>Ventes</span><strong><?= e(format_fcfa($summary['ventes'])) ?></strong>
    <small><?= (int) $summary['commandes'] ?> commande<?= $summary['commandes'] > 1 ? 's' : '' ?> payée<?= $summary['commandes'] > 1 ? 's' : '' ?></small></div>
  <div class="agro-stat"><?= icon('percent') ?><span>Commission</span><strong><?= e(format_fcfa($summary['commission'])) ?></strong></div>
  <div class="agro-stat"><?= icon('wallet2') ?><span>À reverser</span><strong><?= e(format_fcfa($summary['a_reverser'])) ?></strong></div>
  <div class="agro-stat"><?= icon('box-seam') ?><span>Produits en ligne</span><strong><?= (int) $visible ?></strong></div>
</div>

<section class="agro-panel">
  <div class="agro-panel-head"><h2>Comptes</h2><a href="/admin/producteurs?statut=tous">Voir les producteurs</a></div>
  <div class="agro-row"><div class="agro-row-text"><strong>Producteurs validés</strong></div><span class="agro-num"><?= (int) $producers['valide'] ?></span></div>
  <div class="agro-row"><div class="agro-row-text"><strong>Producteurs à valider</strong></div><span class="agro-num"><?= (int) $producers['en_attente'] ?></span></div>
  <div class="agro-row"><div class="agro-row-text"><strong>Producteurs suspendus ou refusés</strong></div><span class="agro-num"><?= (int) ($producers['suspendu'] + $producers['refuse']) ?></span></div>
  <div class="agro-row"><div class="agro-row-text"><strong>Acheteurs</strong></div><span class="agro-num"><?= (int) $users['acheteur'] ?></span></div>
</section>
