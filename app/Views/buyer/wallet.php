<?php use App\Models\{Order, Payment}; ?>
<div class="agro-head"><h1>Mon portefeuille</h1></div>
<div class="agro-stats agro-stats-3">
  <div class="agro-stat"><?= icon('wallet2') ?><span>Total payé</span><strong><?= e(format_fcfa($totals['paye'])) ?></strong></div>
  <div class="agro-stat"><?= icon('cash-stack') ?><span>Remboursé</span><strong><?= e(format_fcfa($totals['rembourse'])) ?></strong></div>
  <div class="agro-stat"><?= icon('piggy-bank') ?><span>Économies réalisées</span><strong><?= e(format_fcfa($savings)) ?></strong></div>
</div>
<section class="agro-panel">
  <div class="agro-panel-head"><h2>Paiements et remboursements</h2></div>
  <?php if (!$movements): ?><p class="agro-empty">Aucun paiement pour le moment.</p><?php endif; ?>
  <?php foreach ($movements as $m): ?>
    <?php $back = $m['sens'] === 'remboursement'; ?>
    <a class="agro-row" href="/acheteur/commandes/<?= (int) $m['commande_id'] ?>">
      <span class="agro-row-text"><strong><?= $back ? 'Remboursement' : 'Paiement' ?> <?= e(Payment::OPERATORS[$m['operateur']]) ?></strong>
        <span><?= e(format_date($m['cree_le'])) ?>, <?= e(Order::reference((int) $m['commande_id'])) ?><?= $m['nb'] > 1 ? ' et ' . ($m['nb'] - 1) . ' autre' . ($m['nb'] > 2 ? 's' : '') : '' ?></span></span>
      <span class="agro-num<?= $back ? ' agro-plus' : '' ?>"><?= $back ? '+' : '−' ?> <?= e(format_fcfa((int) $m['montant'])) ?></span></a>
  <?php endforeach; ?>
</section>
<p class="agro-hint mt-3">AgroConnect ne garde pas d'argent pour vous : vous payez chaque commande avec Wave, Orange Money ou Free Money.</p>
