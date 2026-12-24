<?php
use App\Core\Phone;
use App\Services\OrderFlow;

$id = (int) $order['id'];
$url = '/producteur/commandes/' . $id;
$active = in_array($order['statut'], ['payee', 'confirmee', 'prete', 'remise_livreur', 'litige'], true);
?>
<a class="agro-back" href="/producteur/commandes"><?= icon('arrow-left') ?> Commandes</a>
<div class="agro-head"><div><h1><?= e($title) ?></h1><p><?= e($order['acheteur']) ?>, <?= e(format_date($order['cree_le'])) ?></p></div><?php include __DIR__ . '/../buyer/_order_state.php'; ?></div>
<?php if ($action): ?>
  <form method="post" action="<?= e($url) ?>/etape" class="mb-3"><?= csrf_field() ?><input type="hidden" name="action" value="<?= e($action) ?>">
    <button class="btn btn-primary btn-lg w-100" type="submit"><?= e(OrderFlow::ACTIONS[$action][3]) ?></button></form>
<?php elseif ($order['statut'] === 'remise_livreur'): ?>
  <div class="alert alert-info">En attente de la réception par l'acheteur. Votre argent sera à recevoir dès sa confirmation.</div>
<?php endif; ?>
<div class="agro-cols">
  <section class="agro-panel">
    <?php include __DIR__ . '/../partials/order_lines.php'; ?>
    <dl class="agro-sum">
      <dt>Produits</dt><dd><?= e(format_fcfa((int) $order['sous_total'])) ?></dd>
      <dt>Commission (<?= e(str_replace('.', ',', (string) (float) $order['taux_commission'])) ?> %)</dt><dd>− <?= e(format_fcfa((int) $order['commission'])) ?></dd>
      <dt class="t"><?= $order['statut'] === 'annulee' ? 'Commande annulée' : 'Vous recevez' ?></dt><dd class="t"><?= e(format_fcfa($order['statut'] === 'annulee' ? 0 : (int) $order['net_producteur'])) ?></dd>
    </dl>
  </section>
  <div class="agro-stack">
    <section class="agro-panel"><div class="agro-panel-head"><h2>Livraison</h2></div>
      <p class="mb-0"><?= e(format_date($order['date_livraison'])) ?>, <?= e($order['creneau']) ?><br><?= e($order['zone_livraison']) ?>
        <?php if ($active): ?><br><?= e($order['adresse']) ?><br><a href="tel:<?= e(Phone::international($order['acheteur_telephone'])) ?>"><?= e(Phone::format($order['acheteur_telephone'])) ?></a><?php endif; ?></p></section>
    <section class="agro-panel"><div class="agro-panel-head"><h2>Suivi</h2></div><?php include __DIR__ . '/../partials/order_steps.php'; ?></section>
    <?php include __DIR__ . '/../partials/order_dispute.php'; ?>
    <?php if ($review): ?><section class="agro-panel"><div class="agro-panel-head"><h2>Avis de l'acheteur</h2><span class="agro-num"><?= icon('star-fill') ?> <?= (int) $review['note'] ?> sur 5</span></div>
      <?php if ($review['commentaire']): ?><p class="agro-text mb-0"><?= nl2br(e($review['commentaire'])) ?></p><?php endif; ?></section><?php endif; ?>
    <a class="btn btn-light" href="/producteur/messages/<?= (int) $order['acheteur_id'] ?>"><?= icon('chat-left-text') ?> Écrire à l'acheteur</a>
    <?php $disputeUrl = $url . '/probleme'; include __DIR__ . '/../partials/dispute_form.php'; ?>
  </div>
</div>
