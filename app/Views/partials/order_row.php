<?php
/** Ligne d'une liste de commandes (producteur, admin). Attend $order et $orderBase. */
use App\Models\Order;
?>
<a class="agro-row" href="<?= e($orderBase . (int) $order['id']) ?>">
  <span class="agro-row-text"><strong><?= e(Order::reference((int) $order['id'])) ?>, <?= e($order['acheteur']) ?></strong>
    <span><?= $orderBase === '/admin/commandes/' ? 'Vendu par ' . e($order['producteur']) . '. ' : '' ?>Livraison le <?= e(format_date($order['date_livraison'])) ?>, <?= e($order['creneau']) ?>, <?= e($order['zone_livraison']) ?></span></span>
  <span class="agro-row-end"><span class="agro-num"><?= e(format_fcfa((int) $order['sous_total'])) ?></span><?php include __DIR__ . '/../buyer/_order_state.php'; ?></span>
</a>
