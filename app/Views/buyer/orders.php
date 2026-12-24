<div class="agro-head"><h1>Mes commandes</h1></div>
<section class="agro-panel">
  <?php if (!$orders): ?><p class="agro-empty">Vous n'avez pas encore de commande. <a href="/acheteur/marche">Voir le marché</a></p><?php endif; ?>
  <?php foreach ($orders as $order) { include __DIR__ . '/_order_row.php'; } ?>
</section>
