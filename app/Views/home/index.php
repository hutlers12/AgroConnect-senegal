<section class="agro-banner mb-4">
  <div>
    <h1>Achetez directement auprès des producteurs locaux</h1>
    <p>Restaurants, boutiques et ménages commandent aux producteurs sénégalais, sans intermédiaire.</p>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-light btn-lg" href="/inscription">Créer un compte</a>
      <a class="btn btn-outline-light btn-lg" href="/connexion">Se connecter</a>
    </div>
  </div>
  <img src="<?= e(asset('img/producteur-nguentou-puul.jpg')) ?>" width="1024" height="540" alt="Un agriculteur devant son champ de choux, au Sénégal">
</section>
<?php if ($products): ?>
<div class="agro-section-head"><h2>Dernières récoltes</h2><a href="/connexion">Se connecter pour acheter</a></div>
<div class="agro-grid agro-grid-4">
<?php foreach ($products as $product): ?>
  <article class="agro-card">
    <div class="agro-photo"><?php include __DIR__ . '/../partials/product_photo.php'; ?></div>
    <div class="agro-card-body">
      <h3><?= e($product['nom']) ?></h3>
      <p class="agro-price"><?= e(format_fcfa((int) $product['prix_unitaire'])) ?><small>/<?= e($product['unite']) ?></small></p>
      <p class="agro-meta"><?= icon('geo-alt') ?> <?= e($product['region']) ?></p>
      <p class="agro-meta"><?= icon('person') ?> <?= e($product['producteur']) ?></p>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>
