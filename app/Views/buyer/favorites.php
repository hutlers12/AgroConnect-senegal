<div class="agro-head"><h1>Favoris</h1></div>
<?php if (!$products): ?>
  <div class="agro-panel"><p class="agro-empty">Aucun favori. Appuyez sur le cœur d'un produit pour le retrouver ici. <a href="/acheteur/marche">Voir le marché</a></p></div>
<?php endif; ?>
<div class="agro-grid"><?php foreach ($products as $product) { include __DIR__ . '/_card.php'; } ?></div>
