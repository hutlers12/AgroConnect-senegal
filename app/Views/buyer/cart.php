<div class="agro-head"><h1>Mon panier</h1></div>
<?php if (!$lines): ?>
  <div class="agro-panel"><p class="agro-empty">Votre panier est vide. <a href="/acheteur/marche">Voir le marché</a></p></div>
<?php else: ?>
<div class="agro-cols">
  <section class="agro-panel">
    <?php foreach ($lines as $product): ?>
      <?php $id = (int) $product['id']; $ok = $product['visible'] && (int) $product['quantite'] <= (int) $product['disponible']; ?>
      <div class="agro-row agro-cart-row">
        <span class="agro-thumb"><?php include __DIR__ . '/../partials/product_photo.php'; ?></span>
        <span class="agro-row-text"><strong><?= e($product['nom']) ?></strong>
          <span><?= e(format_fcfa((int) $product['prix_unitaire'])) ?>/<?= e($product['unite']) ?>, <?= e($product['producteur']) ?></span>
          <?php if (!$ok): ?><span class="agro-error"><?= $product['visible'] ? 'Il reste seulement ' . e(format_quantity((int) $product['disponible'], $product['unite'])) : "Ce produit n'est plus disponible" ?></span><?php endif; ?></span>
        <form method="post" action="/acheteur/panier/<?= $id ?>/quantite" class="agro-qty">
          <?= csrf_field() ?>
          <?php if ($product['visible']): ?>
            <input class="form-control" type="number" inputmode="numeric" name="quantite" value="<?= (int) $product['quantite'] ?>" min="1" max="<?= (int) $product['disponible'] ?>" aria-label="Quantité de <?= e($product['nom']) ?>">
            <button class="btn btn-light" type="submit">Mettre à jour</button>
          <?php endif; ?>
        </form>
        <span class="agro-num"><?= $ok ? e(format_fcfa((int) $product['quantite'] * (int) $product['prix_unitaire'])) : '' ?></span>
        <form method="post" action="/acheteur/panier/<?= $id ?>/quantite"><?= csrf_field() ?><input type="hidden" name="quantite" value="0">
          <button class="agro-icon-btn" type="submit" aria-label="Retirer <?= e($product['nom']) ?>"><?= icon('trash') ?></button></form>
      </div>
    <?php endforeach; ?>
  </section>
  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Résumé</h2></div>
    <form method="post" action="/acheteur/zone" class="mb-3" data-auto>
      <?= csrf_field() ?>
      <label class="form-label" for="zone_id">Zone de livraison à Dakar</label>
      <select class="form-select" id="zone_id" name="zone_id"><option value="">Choisir ma zone</option>
        <?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>"<?= $zone && $zone['id'] === $z['id'] ? ' selected' : '' ?>><?= e($z['nom']) ?> (<?= e(format_fcfa((int) $z['tarif'])) ?>)</option><?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-light mt-2" type="submit">Choisir</button></noscript>
    </form>
    <dl class="agro-sum">
      <dt>Produits</dt><dd><?= e(format_fcfa($totals['subtotal'])) ?></dd>
      <dt>Livraison</dt><dd><?= $zone ? e(format_fcfa((int) $zone['tarif'])) : 'à choisir' ?></dd>
      <dt class="t">Total</dt><dd class="t"><?= e(format_fcfa($totals['subtotal'] + (int) ($zone['tarif'] ?? 0))) ?></dd>
    </dl>
    <?php if ($totals['blocked']): ?>
      <button class="btn btn-primary btn-lg w-100" type="button" disabled>Commander</button>
      <p class="agro-hint mt-2">Corrigez d'abord les produits signalés en rouge.</p>
    <?php else: ?>
      <a class="btn btn-primary btn-lg w-100" href="/acheteur/commander">Commander</a>
    <?php endif; ?>
  </section>
</div>
<?php endif; ?>
