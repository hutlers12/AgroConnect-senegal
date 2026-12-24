<?php
use App\Core\Phone;
use App\Models\Payment;

$url = '/admin/commandes/' . (int) $order['id'];
$s = $order['statut'];
?>
<a class="agro-back" href="/admin/commandes"><?= icon('arrow-left') ?> Commandes</a>
<div class="agro-head"><div><h1><?= e($title) ?></h1><p><?= e(format_date($order['cree_le'])) ?></p></div><?php include __DIR__ . '/../buyer/_order_state.php'; ?></div>
<?php if ($refund): ?><div class="alert alert-info"><?= e(format_fcfa((int) $refund['montant'])) ?> à l'acheteur, enregistrés le <?= e(format_date($refund['cree_le'])) ?>. Motif : <?= e($refund['motif']) ?></div><?php endif; ?>
<?php if ($s === 'remise_livreur'): ?>
  <form class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2" method="post" action="<?= e($url) ?>/livree"><?= csrf_field() ?>
    <span>L'acheteur n'a pas encore confirmé. Enregistrez la livraison seulement si vous l'avez vérifiée.</span><button class="btn btn-primary btn-sm" type="submit">Marquer comme livrée</button></form>
<?php endif; ?>
<div class="agro-cols">
  <div class="agro-stack">
    <?php include __DIR__ . '/../partials/order_dispute.php'; ?>
    <section class="agro-panel">
      <?php include __DIR__ . '/../partials/order_lines.php'; ?>
      <dl class="agro-sum">
        <dt>Produits</dt><dd><?= e(format_fcfa((int) $order['sous_total'])) ?></dd>
        <dt>Livraison</dt><dd><?= e(format_fcfa((int) $order['frais_livraison'])) ?></dd>
        <dt class="t">Payé par l'acheteur</dt><dd class="t"><?= e(format_fcfa((int) $order['total'])) ?></dd>
        <dt>Commission (<?= e(str_replace('.', ',', (string) (float) $order['taux_commission'])) ?> %)</dt><dd><?= e(format_fcfa((int) $order['commission'])) ?></dd>
        <dt>Part du producteur</dt><dd><?= e(format_fcfa((int) $order['net_producteur'])) ?><?= $paidOut ? ' (envoyée)' : '' ?></dd>
      </dl>
    </section>
    <?php if ($canRefund): ?>
    <section class="agro-panel">
      <div class="agro-panel-head"><h2><?= $s === 'litige' ? 'Votre décision' : 'Annuler la commande' ?></h2></div>
      <?php if ($s === 'litige'): ?>
      <form method="post" action="<?= e($url) ?>/reprendre" class="mb-4"><?= csrf_field() ?>
        <label class="form-label" for="m1">Clore sans remboursement, la commande reprend</label>
        <input class="form-control mb-2" id="m1" name="motif" minlength="5" maxlength="255" placeholder="Explication pour l'acheteur et le producteur" required>
        <button class="btn btn-light" type="submit">Reprendre la commande</button></form>
      <?php endif; ?>
      <form method="post" action="<?= e($url) ?>/rembourser"><?= csrf_field() ?>
        <label class="form-label" for="m2">Annuler et rembourser l'acheteur</label>
        <input class="form-control mb-2" id="m2" name="motif" minlength="5" maxlength="255" placeholder="Motif pour l'acheteur et le producteur" required>
        <button class="btn btn-danger" type="submit">Annuler et rembourser</button>
        <p class="agro-hint mt-2">Cette décision est définitive. Envoyez ensuite l'argent à l'acheteur avec votre compte <?= $payment ? e(Payment::OPERATORS[$payment['operateur']]) : 'mobile' ?>.</p></form>
    </section>
    <?php endif; ?>
  </div>
  <div class="agro-stack">
    <section class="agro-panel"><div class="agro-panel-head"><h2>Suivi</h2></div><?php include __DIR__ . '/../partials/order_steps.php'; ?></section>
    <section class="agro-panel"><div class="agro-panel-head"><h2>Contacts</h2></div>
      <p><strong>Acheteur</strong><br><?= e($order['acheteur']) ?>, <?= e(Phone::format($order['acheteur_telephone'])) ?></p>
      <p class="mb-0"><strong>Producteur</strong><br><?= e($order['producteur']) ?>, <?= e(Phone::format($order['producteur_telephone'])) ?></p></section>
    <section class="agro-panel"><div class="agro-panel-head"><h2>Livraison</h2></div>
      <p class="mb-0"><?= e($order['adresse']) ?><br><?= e($order['zone_livraison']) ?><br><?= e(format_date($order['date_livraison'])) ?>, <?= e($order['creneau']) ?></p></section>
    <?php if ($payment): ?><section class="agro-panel"><div class="agro-panel-head"><h2>Paiement</h2></div>
      <p class="mb-0"><?= e(Payment::OPERATORS[$payment['operateur']]) ?><?= $payment['fournisseur'] === 'fake' ? ' (simulé)' : '' ?>, <?= e(Phone::format($payment['telephone_paiement'])) ?><br><small class="text-muted text-break"><?= e($payment['reference_interne']) ?></small></p></section><?php endif; ?>
    <?php if ($review): ?><section class="agro-panel"><div class="agro-panel-head"><h2>Avis</h2><span class="agro-num"><?= icon('star-fill') ?> <?= (int) $review['note'] ?> sur 5</span></div>
      <?php if ($review['commentaire']): ?><p class="agro-text mb-0"><?= nl2br(e($review['commentaire'])) ?></p><?php endif; ?></section><?php endif; ?>
  </div>
</div>
