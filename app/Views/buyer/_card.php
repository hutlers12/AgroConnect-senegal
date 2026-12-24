<?php
/** Carte produit. Attend $product et $favorites ; $here = page de retour. */
use App\Models\Product;

$id = (int) $product['id'];
$fav = isset($favorites[$id]);
$visible = (bool) $product['visible'];
$stock = (int) $product['quantite_disponible'] - (int) $product['quantite_reservee'];
$off = Product::discount($product);
$here = (string) ($_SERVER['REQUEST_URI'] ?? '/acheteur');
$future = $product['date_disponibilite'] > date('Y-m-d');
?>
<article class="agro-card">
  <div class="agro-photo">
    <?php include __DIR__ . '/../partials/product_photo.php'; ?>
    <?php if ($off > 0): ?><span class="agro-tag">−<?= $off ?> %</span><?php endif; ?>
    <form method="post" action="/acheteur/favoris/<?= $id ?>">
      <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e($here) ?>"><input type="hidden" name="favori" value="<?= $fav ? 0 : 1 ?>">
      <button class="agro-fav<?= $fav ? ' on' : '' ?>" type="submit" aria-label="<?= $fav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?> : <?= e($product['nom']) ?>"><?= icon($fav ? 'heart-fill' : 'heart') ?></button>
    </form>
  </div>
  <div class="agro-card-body">
    <h3><?php if ($visible): ?><a href="/acheteur/produits/<?= $id ?>"><?= e($product['nom']) ?></a><?php else: ?><?= e($product['nom']) ?><?php endif; ?></h3>
    <p class="agro-price"><?= e(format_fcfa((int) $product['prix_unitaire'])) ?><small>/<?= e($product['unite']) ?></small>
      <?php if ($off > 0): ?><s><?= e(format_fcfa((int) $product['prix_barre'])) ?></s><?php endif; ?></p>
    <p class="agro-meta"><?= icon('geo-alt') ?> <?= e($product['region']) ?></p>
    <p class="agro-meta"><?= icon('person') ?> <?= e($product['producteur']) ?></p>
    <p class="agro-stock<?= $visible ? '' : ' off' ?>"><?= !$visible ? 'Indisponible' : ($future ? 'Dès le ' . e(format_date($product['date_disponibilite'])) : e(format_quantity($stock, $product['unite'])) . ' en stock') ?></p>
    <?php if ($visible): ?>
    <form method="post" action="/acheteur/panier/<?= $id ?>" class="mt-auto w-100">
      <?= csrf_field() ?><input type="hidden" name="quantite" value="1"><input type="hidden" name="retour" value="<?= e($here) ?>">
      <button class="btn btn-primary w-100" type="submit">Ajouter au panier</button>
    </form>
    <?php endif; ?>
  </div>
</article>
