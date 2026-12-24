<?php
use App\Models\Product;

$tabs = ['tous' => 'Tous', 'en_ligne' => 'En ligne', 'epuise' => 'Épuisés', 'hors_ligne' => 'Hors ligne'];
?>
<div class="agro-head">
  <h1>Mes produits</h1>
  <?php if ($canEdit): ?>
    <a class="btn btn-primary btn-lg" href="/producteur/publier"><?= icon('plus-lg') ?> Publier une récolte</a>
  <?php endif; ?>
</div>

<div class="agro-chips">
  <?php foreach ($tabs as $key => $label): ?>
    <a class="<?= $filter === $key ? 'active' : '' ?>" href="/producteur/produits?etat=<?= e($key) ?>"<?= $filter === $key ? ' aria-current="true"' : '' ?>>
      <?= e($label) ?> <span><?= (int) $counts[$key] ?></span></a>
  <?php endforeach; ?>
</div>

<?php if (!$products): ?>
  <div class="agro-panel"><p class="agro-empty">Aucun produit dans cette liste.</p></div>
<?php endif; ?>

<div class="agro-grid agro-grid-wide">
<?php foreach ($products as $product): ?>
  <?php $url = '/producteur/produits/' . (int) $product['id']; $state = Product::state($product); ?>
  <article class="agro-card">
    <div class="agro-photo"><?php include __DIR__ . '/../partials/product_photo.php'; ?></div>
    <div class="agro-card-body">
      <?php include __DIR__ . '/_state.php'; ?>
      <h2><?= e($product['nom']) ?></h2>
      <p class="agro-price"><?= e(format_fcfa((int) $product['prix_unitaire'])) ?> <small>/ <?= e($product['unite']) ?></small></p>
      <p class="agro-meta"><?= e($product['categorie']) ?> · <?= e(format_quantity((int) $product['quantite_disponible'], $product['unite'])) ?>
        <?php if ((int) $product['quantite_reservee'] > 0): ?>, dont <?= e(format_int((int) $product['quantite_reservee'])) ?> en cours d'achat<?php endif; ?>
        <br>Disponible le <?= e(format_date($product['date_disponibilite'])) ?></p>

      <?php if ($canEdit && $state !== 'suspendu'): ?>
      <div class="agro-actions">
        <a class="btn btn-outline-primary" href="<?= e($url) ?>"><?= icon('pencil') ?> Modifier</a>
        <form method="post" action="<?= e($url) ?>/etat">
          <?= csrf_field() ?><input type="hidden" name="en_ligne" value="<?= $state === 'hors_ligne' ? '1' : '0' ?>">
          <button class="btn btn-light" type="submit"><?= $state === 'hors_ligne' ? icon('eye') . ' Mettre en ligne' : icon('eye-slash') . ' Masquer' ?></button>
        </form>
        <details>
          <summary class="btn btn-light" aria-label="Supprimer <?= e($product['nom']) ?>"><?= icon('trash') ?></summary>
          <form method="post" action="<?= e($url) ?>/supprimer">
            <?= csrf_field() ?>
            <button class="btn btn-danger" type="submit">Confirmer la suppression</button>
          </form>
        </details>
      </div>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>
