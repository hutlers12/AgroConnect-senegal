<h1 class="visually-hidden">Tableau de bord</h1>

<section class="agro-banner">
  <div>
    <h2>Achetez directement auprès des producteurs locaux</h2>
    <p>Des récoltes fraîches, au prix fixé par le producteur.</p>
    <a class="btn btn-light btn-lg" href="/acheteur/marche">Explorer le marché</a>
  </div>
  <img src="<?= e(asset('img/producteur-nguentou-puul.jpg')) ?>" width="1024" height="540" alt="Un agriculteur devant son champ de choux, au Sénégal">
</section>

<div class="agro-stats">
  <a class="agro-stat" href="/acheteur/marche"><?= icon('basket') ?><span>Produits disponibles</span><strong><?= e(format_int($available)) ?></strong></a>
  <a class="agro-stat" href="/acheteur/commandes"><?= icon('truck') ?><span>Commandes en cours</span><strong><?= (int) $summary['en_cours'] ?></strong></a>
  <a class="agro-stat" href="/acheteur/producteurs"><?= icon('people') ?><span>Producteurs partenaires</span><strong><?= e(format_int(array_sum($regions))) ?></strong></a>
  <div class="agro-stat"><?= icon('piggy-bank') ?><span>Économies réalisées</span><strong><?= e(format_fcfa($savings)) ?></strong></div>
</div>

<section class="agro-section">
  <div class="agro-section-head"><h2>Produits<?= $region !== '' ? ' de la région de ' . e($region) : ' du moment' ?></h2><a href="/acheteur/marche">Voir le marché</a></div>
  <?php if (!$products): ?>
    <div class="agro-panel"><p class="agro-empty">Aucun produit disponible<?= $region !== '' ? ' dans cette région pour le moment. Choisissez « Tout le Sénégal » en haut de la page.' : ' pour le moment.' ?></p></div>
  <?php endif; ?>
  <div class="agro-grid agro-grid-4"><?php foreach ($products as $product) { include __DIR__ . '/_card.php'; } ?></div>
</section>

<div class="agro-cols">
  <?php $chartTitle = 'Évolution de mes achats'; $chartUrl = '/acheteur'; include __DIR__ . '/../partials/chart.php'; ?>
  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Dernières commandes</h2><?php if ($orders): ?><a href="/acheteur/commandes">Tout voir</a><?php endif; ?></div>
    <?php if (!$orders): ?><p class="agro-empty">Vous n'avez pas encore de commande.</p><?php endif; ?>
    <?php foreach ($orders as $order) { include __DIR__ . '/_order_row.php'; } ?>
  </section>
</div>

<div class="agro-cols">
  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Producteurs par région</h2><a href="/acheteur/producteurs">Tout voir</a></div>
    <?php include __DIR__ . '/../partials/map.php'; ?>
  </section>
  <div class="agro-stack">
  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Consultés récemment</h2></div>
    <?php if (!$viewed): ?><p class="agro-empty">Les produits que vous ouvrez apparaîtront ici.</p><?php endif; ?>
    <?php foreach ($viewed as $product) { include __DIR__ . '/_mini.php'; } ?>
  </section>
  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Recommandés pour vous</h2></div>
    <?php if (!$recommended): ?><p class="agro-empty">Pas d'autre produit à vous proposer pour le moment.</p><?php endif; ?>
    <?php foreach ($recommended as $product) { include __DIR__ . '/_mini.php'; } ?>
  </section>
  </div>
</div>
