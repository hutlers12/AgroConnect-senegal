<?php use App\Models\Order; $product = ['photo' => $order['photo']]; ?>
<a class="agro-row" href="/acheteur/commandes/<?= (int) $order['id'] ?>">
  <span class="agro-thumb"><?php include __DIR__ . '/../partials/product_photo.php'; ?></span>
  <span class="agro-row-text"><strong><?= e(Order::reference((int) $order['id'])) ?></strong>
    <span><?= e(format_date($order['cree_le'])) ?>, <?= (int) $order['nb_articles'] ?> article<?= $order['nb_articles'] > 1 ? 's' : '' ?></span></span>
  <span class="agro-row-end"><span class="agro-num"><?= e(format_fcfa((int) $order['total'])) ?></span><?php include __DIR__ . '/_order_state.php'; ?></span>
</a>
