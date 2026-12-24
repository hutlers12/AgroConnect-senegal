<?php
use App\Models\Product;

$id = (int) $product['id'];
$stock = (int) $product['quantite_disponible'] - (int) $product['quantite_reservee'];
$off = Product::discount($product);
$fav = isset($favorites[$id]);
$self = '/acheteur/produits/' . $id;
?>
<a class="agro-back" href="/acheteur/marche"><?= icon('arrow-left') ?> Marché</a>
<div class="agro-product">
  <div class="agro-photo"><?php include __DIR__ . '/../partials/product_photo.php'; ?></div>
  <div class="agro-panel">
    <p class="agro-meta"><?= e($product['categorie']) ?><?= $product['bio'] ? ', produit bio' : '' ?></p>
    <h1><?= e($product['nom']) ?></h1>
    <p class="agro-price agro-price-lg"><?= e(format_fcfa((int) $product['prix_unitaire'])) ?><small>/<?= e($product['unite']) ?></small>
      <?php if ($off > 0): ?><s><?= e(format_fcfa((int) $product['prix_barre'])) ?></s> <span class="agro-pill agro-pill-warn">−<?= $off ?> %</span><?php endif; ?></p>
    <?php if ($product['description']): ?><p><?= nl2br(e($product['description'])) ?></p><?php endif; ?>
    <dl class="agro-facts">
      <dt>Producteur</dt><dd><a href="/acheteur/marche?producteur=<?= (int) $product['producteur_id'] ?>"><?= e($product['producteur']) ?></a></dd>
      <dt>Région</dt><dd><?= e($product['region']) ?>, <?= e($product['commune']) ?></dd>
      <dt>Stock</dt><dd><?= e(format_quantity($stock, $product['unite'])) ?></dd>
      <dt>Disponible</dt><dd><?= $product['date_disponibilite'] > date('Y-m-d') ? 'à partir du ' . e(format_date($product['date_disponibilite'])) : 'maintenant' ?></dd>
      <?php if ((int) $product['nb_avis'] > 0): ?><dt>Avis</dt><dd><?= icon('star-fill') ?> <?= e(format_rating($product['note'])) ?> sur 5 (<?= (int) $product['nb_avis'] ?>)</dd><?php endif; ?>
    </dl>
    <form method="post" action="/acheteur/panier/<?= $id ?>" class="agro-buy">
      <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e($self) ?>">
      <div><label class="form-label" for="quantite">Quantité (<?= e($product['unite']) ?>)</label>
        <input class="form-control form-control-lg" type="number" inputmode="numeric" id="quantite" name="quantite" value="1" min="1" max="<?= $stock ?>" required></div>
      <button class="btn btn-primary btn-lg" type="submit">Ajouter au panier</button>
    </form>
    <form method="post" action="/acheteur/favoris/<?= $id ?>">
      <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e($self) ?>"><input type="hidden" name="favori" value="<?= $fav ? 0 : 1 ?>">
      <button class="btn btn-light w-100" type="submit"><?= icon($fav ? 'heart-fill' : 'heart') ?> <?= $fav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?></button>
    </form>
    <a class="btn btn-light w-100 mt-2" href="/acheteur/messages/<?= (int) $product['producteur_id'] ?>"><?= icon('chat-left-text') ?> Écrire au producteur</a>
  </div>
</div>
