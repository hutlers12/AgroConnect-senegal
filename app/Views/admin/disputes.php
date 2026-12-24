<?php use App\Models\Order; ?>
<div class="agro-head"><h1>Litiges</h1></div>
<section class="agro-panel">
  <?php if (!$disputes): ?><p class="agro-empty">Aucun litige.</p><?php endif; ?>
  <?php foreach ($disputes as $d): ?>
    <?php [$class, $label] = ['ouvert' => ['bad', 'À traiter'], 'en_cours' => ['bad', 'À traiter'], 'resolu' => ['ok', 'Remboursé'], 'rejete' => ['off', 'Sans remboursement']][$d['statut']]; ?>
    <a class="agro-row" href="/admin/commandes/<?= (int) $d['commande_id'] ?>">
      <span class="agro-row-text"><strong><?= e(Order::reference((int) $d['commande_id'])) ?>, signalé par <?= e($d['auteur']) ?></strong><span><?= e(format_date($d['cree_le'])) ?>. <?= e(mb_strimwidth($d['motif'], 0, 120, '…')) ?></span></span>
      <span class="agro-row-end"><span class="agro-num"><?= e(format_fcfa((int) $d['total'])) ?></span><span class="agro-pill agro-pill-<?= e($class) ?>"><?= e($label) ?></span></span></a>
  <?php endforeach; ?>
</section>
