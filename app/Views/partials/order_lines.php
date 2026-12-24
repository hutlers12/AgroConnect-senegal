<?php /** Produits et total d'une commande. Attend $order et $lines. */ ?>
<?php foreach ($lines as $product): ?>
  <div class="agro-row"><span class="agro-thumb"><?php include __DIR__ . '/product_photo.php'; ?></span>
    <span class="agro-row-text"><strong><?= e($product['nom_produit']) ?></strong><span><?= e(format_quantity((int) $product['quantite'], $product['unite'])) ?> à <?= e(format_fcfa((int) $product['prix_unitaire'])) ?></span></span>
    <span class="agro-num"><?= e(format_fcfa((int) $product['total_ligne'])) ?></span></div>
<?php endforeach; ?>
