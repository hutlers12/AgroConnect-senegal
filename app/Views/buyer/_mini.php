<a class="agro-row" href="/acheteur/produits/<?= (int) $product['id'] ?>">
  <span class="agro-thumb"><?php include __DIR__ . '/../partials/product_photo.php'; ?></span>
  <span class="agro-row-text"><strong><?= e($product['nom']) ?></strong><span><?= e($product['producteur']) ?>, <?= e($product['region']) ?></span></span>
  <span class="agro-num"><?= e(format_fcfa((int) $product['prix_unitaire'])) ?><small>/<?= e($product['unite']) ?></small></span>
</a>
