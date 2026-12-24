<?php
use App\Models\{Order, Payment};

$id = (int) $checkout['id'];
$status = $checkout['statut'];
?>
<div class="agro-form">
<?php if ($status === 'en_attente_paiement'): ?>
  <h1>Paiement</h1>
  <section class="agro-panel">
    <dl class="agro-sum mt-0">
      <dt>Moyen de paiement</dt><dd><?= e(Payment::OPERATORS[$checkout['operateur']]) ?></dd>
      <dt>Numéro</dt><dd><?= e(App\Core\Phone::format($checkout['telephone_paiement'])) ?></dd>
      <dt class="t">À payer</dt><dd class="t"><?= e(format_fcfa((int) $checkout['total'])) ?></dd>
    </dl>
    <p class="agro-hint mb-3">Vos produits sont réservés jusqu'à <?= e(date('H:i', strtotime($checkout['expire_le']))) ?>.</p>
    <?php if ($checkout['fournisseur'] === 'fake'): ?>
      <div class="alert alert-warning"><strong>Paiement simulé.</strong> Aucun argent n'est débité. Choisissez le résultat à tester.</div>
      <form method="post" action="/acheteur/paiement/<?= $id ?>/simuler" class="d-grid gap-2" data-pay>
        <?= csrf_field() ?>
        <button class="btn btn-primary btn-lg" type="submit" name="resultat" value="reussi">Simuler un paiement réussi</button>
        <button class="btn btn-light btn-lg" type="submit" name="resultat" value="echoue">Simuler un échec</button>
      </form>
    <?php endif; ?>
    <form method="post" action="/acheteur/paiement/<?= $id ?>/annuler"><?= csrf_field() ?><button class="btn btn-link w-100 mt-2" type="submit">Annuler et revenir au panier</button></form>
  </section>
<?php elseif ($status === 'paye'): ?>
  <h1>Commande payée</h1>
  <section class="agro-panel">
    <p class="agro-done"><?= icon('check-circle') ?> <?= e(format_fcfa((int) $checkout['total'])) ?> payés avec <?= e(Payment::OPERATORS[$checkout['operateur']]) ?></p>
    <p>Livraison le <?= e(format_date($checkout['date_livraison'])) ?>, <?= e($checkout['creneau']) ?>, à l'adresse : <?= e($checkout['adresse']) ?> (<?= e($checkout['zone']) ?>).</p>
    <?php if (count($orders) > 1): ?><p class="agro-hint">Votre panier vient de <?= count($orders) ?> producteurs : chacun prépare sa commande.</p><?php endif; ?>
    <?php foreach ($orders as $o): ?>
      <a class="agro-row" href="/acheteur/commandes/<?= (int) $o['id'] ?>"><span class="agro-row-text"><strong><?= e(Order::reference((int) $o['id'])) ?></strong><span><?= e($o['producteur']) ?></span></span>
        <span class="agro-num"><?= e(format_fcfa((int) $o['sous_total'])) ?></span></a>
    <?php endforeach; ?>
    <a class="btn btn-primary btn-lg w-100 mt-3" href="/acheteur/commandes">Suivre mes commandes</a>
  </section>
<?php else: ?>
  <h1><?= $status === 'expire' ? 'Temps de paiement dépassé' : ($status === 'annule' ? 'Paiement annulé' : 'Paiement refusé') ?></h1>
  <section class="agro-panel">
    <p>Rien n'a été débité et votre panier est gardé.</p>
    <a class="btn btn-primary btn-lg w-100" href="/acheteur/panier">Revenir au panier</a>
  </section>
<?php endif; ?>
</div>
