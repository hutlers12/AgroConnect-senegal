<?php use App\Models\Order; ?>
<div class="agro-head"><h1>Mes revenus</h1></div>
<div class="agro-stats agro-stats-3">
  <div class="agro-stat"><?= icon('clock') ?><span>Commandes en cours</span><strong><?= e(format_fcfa($totals['a_venir'])) ?></strong><small>après livraison</small></div>
  <div class="agro-stat"><?= icon('wallet2') ?><span>À recevoir</span><strong><?= e(format_fcfa($totals['a_recevoir'])) ?></strong><small>commandes livrées</small></div>
  <div class="agro-stat"><?= icon('cash-stack') ?><span>Déjà reçu</span><strong><?= e(format_fcfa($totals['recu'])) ?></strong><small>depuis le début</small></div>
</div>
<section class="agro-panel">
  <div class="agro-panel-head"><h2>Par commande, après commission</h2></div>
  <?php if (!$payouts): ?><p class="agro-empty">Votre argent apparaîtra ici après votre première livraison.</p><?php endif; ?>
  <?php foreach ($payouts as $p): ?>
    <?php [$class, $label] = $p['commande_statut'] === 'litige' ? ['bad', 'Litige'] : ['a_reverser' => ['warn', 'À recevoir'], 'reverse' => ['ok', 'Reçu'], 'annule' => ['off', 'Annulé']][$p['statut']]; ?>
    <a class="agro-row" href="/producteur/commandes/<?= (int) $p['commande_id'] ?>">
      <span class="agro-row-text"><strong><?= e(Order::reference((int) $p['commande_id'])) ?></strong>
        <span><?= $p['statut'] === 'reverse' ? 'Envoyé le ' . e(format_date((string) $p['reverse_le'])) . ', référence ' . e((string) $p['reference_transfert']) : 'Livrée le ' . e(format_date($p['cree_le'])) ?></span></span>
      <span class="agro-row-end"><span class="agro-num"><?= e(format_fcfa((int) $p['montant'])) ?></span><span class="agro-pill agro-pill-<?= e($class) ?>"><?= e($label) ?></span></span></a>
  <?php endforeach; ?>
</section>
