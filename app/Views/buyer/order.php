<?php $id = (int) $order['id']; $url = '/acheteur/commandes/' . $id; $s = $order['statut']; ?>
<a class="agro-back" href="/acheteur/commandes"><?= icon('arrow-left') ?> Mes commandes</a>
<div class="agro-head"><div><h1><?= e($title) ?></h1><p><?= e($order['producteur']) ?>, <?= e(format_date($order['cree_le'])) ?></p></div><?php include __DIR__ . '/_order_state.php'; ?></div>

<?php if ($s === 'en_attente_paiement'): ?>
  <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2"><span>Cette commande n'est pas encore payée.</span>
    <a class="btn btn-primary btn-sm" href="/acheteur/paiement/<?= (int) $order['checkout_id'] ?>">Payer maintenant</a></div>
<?php elseif ($s === 'remise_livreur'): ?>
  <form class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2" method="post" action="<?= e($url) ?>/recue"><?= csrf_field() ?>
    <span>Votre commande est chez le livreur. Confirmez seulement quand vous l'avez en main.</span>
    <button class="btn btn-primary" type="submit">J'ai reçu ma commande</button></form>
<?php elseif ($refund): ?>
  <div class="alert alert-info">Commande annulée. <?= e(format_fcfa((int) $refund['montant'])) ?> remboursés le <?= e(format_date($refund['cree_le'])) ?>. Motif : <?= e($refund['motif']) ?></div>
<?php endif; ?>

<div class="agro-cols">
  <div class="agro-stack">
  <section class="agro-panel">
    <?php include __DIR__ . '/../partials/order_lines.php'; ?>
    <dl class="agro-sum">
      <dt>Produits</dt><dd><?= e(format_fcfa((int) $order['sous_total'])) ?></dd>
      <dt>Livraison</dt><dd><?= e(format_fcfa((int) $order['frais_livraison'])) ?></dd>
      <dt class="t">Total</dt><dd class="t"><?= e(format_fcfa((int) $order['total'])) ?></dd>
    </dl>
  </section>
  <?php if ($s === 'livree' && !$review): ?>
    <form class="agro-panel" method="post" action="<?= e($url) ?>/avis"><?= csrf_field() ?>
      <div class="agro-panel-head"><h2>Votre avis sur <?= e($order['producteur']) ?></h2></div>
      <fieldset class="mb-3"><legend class="form-label">Note sur 5</legend><div class="agro-choices agro-notes"><?php for ($i = 1; $i <= 5; $i++): ?>
        <label><input type="radio" name="note" value="<?= $i ?>" required><span><?= $i ?></span></label><?php endfor; ?></div></fieldset>
      <label class="form-label" for="commentaire">Commentaire <small>(facultatif)</small></label>
      <textarea class="form-control mb-3" id="commentaire" name="commentaire" rows="2" maxlength="500"></textarea>
      <button class="btn btn-primary" type="submit">Envoyer mon avis</button>
    </form>
  <?php elseif ($review): ?>
    <section class="agro-panel"><div class="agro-panel-head"><h2>Votre avis</h2><span class="agro-num"><?= icon('star-fill') ?> <?= (int) $review['note'] ?> sur 5</span></div>
      <?php if ($review['commentaire']): ?><p class="agro-text mb-0"><?= nl2br(e($review['commentaire'])) ?></p><?php endif; ?></section>
  <?php endif; ?>
  </div>
  <div class="agro-stack">
    <?php if ($s !== 'en_attente_paiement' && isset($dates['payee']) || in_array($s, App\Services\OrderFlow::STEPS, true)): ?>
      <section class="agro-panel"><div class="agro-panel-head"><h2>Suivi</h2></div><?php include __DIR__ . '/../partials/order_steps.php'; ?></section>
    <?php endif; ?>
    <?php include __DIR__ . '/../partials/order_dispute.php'; ?>
    <section class="agro-panel"><div class="agro-panel-head"><h2>Livraison</h2></div>
      <p class="mb-0"><?= e($order['adresse']) ?><br><?= e($order['zone_livraison']) ?><br><?= e(format_date($order['date_livraison'])) ?>, <?= e($order['creneau']) ?></p></section>
    <a class="btn btn-light" href="/acheteur/messages/<?= (int) $order['producteur_id'] ?>"><?= icon('chat-left-text') ?> Écrire au producteur</a>
    <?php $disputeUrl = $url . '/probleme'; include __DIR__ . '/../partials/dispute_form.php'; ?>
  </div>
</div>
