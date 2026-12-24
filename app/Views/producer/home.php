<?php $s = $producer['statut_validation']; $canEdit = $s === 'valide'; ?>
<div class="agro-head">
  <div>
    <h1>Bonjour <?= e($user['nom']) ?></h1>
    <p><?= icon('geo-alt') ?> <?= e($producer['region']) ?> · <?= e($producer['commune']) ?></p>
  </div>
  <?php if ($canEdit): ?>
    <a class="btn btn-primary btn-lg" href="/producteur/publier"><?= icon('plus-lg') ?> Publier une récolte</a>
  <?php endif; ?>
</div>

<?php if ($s === 'en_attente'): ?>
  <div class="alert alert-warning"><strong>Compte en attente de validation.</strong>
    L'administrateur vérifie votre inscription. Vous pourrez publier vos récoltes dès qu'elle sera validée.</div>
<?php elseif ($s === 'refuse'): ?>
  <div class="alert alert-danger"><strong>Inscription refusée.</strong> <?= e($producer['motif_refus'] ?? '') ?></div>
<?php elseif ($s === 'suspendu'): ?>
  <div class="alert alert-danger"><strong>Compte suspendu.</strong> <?= e($producer['motif_refus'] ?? '') ?>
    Vos produits ne sont plus visibles. Contactez l'administrateur.</div>
<?php endif; ?>

<div class="agro-stats">
  <div class="agro-stat">
    <?= icon('wallet2') ?>
    <span>Revenus ce mois, après commission</span>
    <strong><?= e(format_fcfa($summary['revenus_mois'])) ?></strong>
    <small><?= e(format_fcfa($summary['a_recevoir'])) ?> à recevoir</small>
  </div>
  <a class="agro-stat" href="/producteur/produits?etat=en_ligne">
    <?= icon('box-seam') ?><span>Produits en ligne</span><strong><?= (int) $counts['en_ligne'] ?></strong>
  </a>
  <a class="agro-stat" href="/producteur/produits?etat=epuise">
    <?= icon('exclamation-triangle') ?><span>Produits épuisés</span><strong><?= (int) $counts['epuise'] ?></strong>
  </a>
  <a class="agro-stat" href="/producteur/commandes">
    <?= icon('basket') ?><span>Commandes à préparer</span><strong><?= (int) $summary['a_preparer'] ?></strong>
  </a>
</div>

<?php $chartTitle = 'Évolution de mes ventes'; $chartUrl = '/producteur'; include __DIR__ . '/../partials/chart.php'; ?>

<div class="agro-cols">
  <section class="agro-panel">
    <div class="agro-panel-head">
      <h2>Mes produits</h2>
      <?php if ($products): ?><a href="/producteur/produits">Voir tout</a><?php endif; ?>
    </div>
    <?php if (!$products): ?>
      <p class="agro-empty">Vous n'avez pas encore de produit.
        <?= $canEdit ? 'Publiez votre première récolte : une photo, une quantité et un prix suffisent.' : '' ?></p>
    <?php endif; ?>
    <?php foreach ($products as $product): ?>
      <div class="agro-row">
        <div class="agro-thumb"><?php include __DIR__ . '/../partials/product_photo.php'; ?></div>
        <div class="agro-row-text">
          <strong><?= e($product['nom']) ?></strong>
          <span><?= e(format_quantity((int) $product['quantite_disponible'], $product['unite'])) ?> · <?= e(format_fcfa((int) $product['prix_unitaire'])) ?> / <?= e($product['unite']) ?></span>
        </div>
        <?php include __DIR__ . '/_state.php'; ?>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Messages d'AgroConnect</h2></div>
    <?php if (!$notifications): ?><p class="agro-empty">Aucun message pour le moment.</p><?php endif; ?>
    <?php foreach ($notifications as $n): ?>
      <div class="agro-note">
        <strong><?= e($n['sujet']) ?></strong> <small><?= e(format_date($n['cree_le'])) ?></small>
        <p><?= e($n['message']) ?></p>
      </div>
    <?php endforeach; ?>
  </section>
</div>
