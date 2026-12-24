<?php
$link = static function (array $change) use ($filters, $sort): string {
    $q = array_filter($change + [
        'q' => $filters['q'], 'categorie' => $filters['categorie'], 'producteur' => $filters['producteur'], 'region' => $filters['region'],
        'promo' => $filters['promo'] ? 1 : null, 'bio' => $filters['bio'] ? 1 : null, 'tri' => $sort === 'prix' ? 'prix' : null,
    ]);
    return '/acheteur/marche' . ($q ? '?' . http_build_query($q) : '');
};
?>
<div class="agro-head">
  <div><h1><?= $producer ? 'Produits de ' . e($producer['nom']) : 'Marché' ?></h1>
    <p><?= count($products) ?> produit<?= count($products) > 1 ? 's' : '' ?><?= $filters['q'] !== '' ? ' pour « ' . e($filters['q']) . ' »' : '' ?><?= $filters['region'] !== '' ? ', région de ' . e($filters['region']) : '' ?></p></div>
  <a class="btn btn-light" href="<?= e($link(['tri' => $sort === 'prix' ? null : 'prix'])) ?>"><?= $sort === 'prix' ? 'Trier par date' : 'Trier par prix' ?></a>
</div>
<div class="agro-chips">
  <a class="<?= $filters['categorie'] ? '' : 'active' ?>" href="<?= e($link(['categorie' => null])) ?>">Tout</a>
  <?php foreach ($categories as $c): $on = $filters['categorie'] === (int) $c['id']; ?>
    <a class="<?= $on ? 'active' : '' ?>" href="<?= e($link(['categorie' => $c['id']])) ?>"><?= e($c['nom']) ?></a>
  <?php endforeach; ?>
  <a class="<?= $filters['promo'] ? 'active' : '' ?>" href="<?= e($link(['promo' => $filters['promo'] ? null : 1])) ?>">En promotion</a>
  <a class="<?= $filters['bio'] ? 'active' : '' ?>" href="<?= e($link(['bio' => $filters['bio'] ? null : 1])) ?>">Bio</a>
</div>
<?php if (!$products): ?>
  <div class="agro-panel"><p class="agro-empty">Aucun produit ne correspond. <a href="/acheteur/marche">Voir tout le marché</a></p></div>
<?php endif; ?>
<div class="agro-grid"><?php foreach ($products as $product) { include __DIR__ . '/_card.php'; } ?></div>
