<div class="agro-head"><h1>Commandes</h1></div>
<?php $tabsUrl = '/producteur/commandes'; include __DIR__ . '/../partials/order_tabs.php'; ?>
<section class="agro-panel">
  <?php if (!$orders): ?><p class="agro-empty">Aucune commande dans cette liste.</p><?php endif; ?>
  <?php $orderBase = '/producteur/commandes/'; foreach ($orders as $order) { include __DIR__ . '/../partials/order_row.php'; } ?>
</section>
