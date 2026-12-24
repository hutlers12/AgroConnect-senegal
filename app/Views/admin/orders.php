<div class="agro-head"><h1>Commandes</h1></div>
<?php $tabsUrl = '/admin/commandes'; include __DIR__ . '/../partials/order_tabs.php'; ?>
<form method="get" action="/admin/commandes" class="d-flex gap-2 mb-3"><input type="hidden" name="etat" value="<?= e($group) ?>">
  <input type="search" class="form-control" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Numéro, acheteur ou producteur" aria-label="Rechercher une commande">
  <button class="btn btn-light" type="submit">Rechercher</button></form>
<section class="agro-panel">
  <?php if (!$orders): ?><p class="agro-empty">Aucune commande dans cette liste.</p><?php endif; ?>
  <?php $orderBase = '/admin/commandes/'; foreach ($orders as $order) { include __DIR__ . '/../partials/order_row.php'; } ?>
</section>
<?php if (count($orders) >= 200): ?><p class="agro-hint mt-2">Les 200 premières commandes sont affichées : affinez avec la recherche.</p><?php endif; ?>
