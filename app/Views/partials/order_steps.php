<?php
/** Étapes d'une commande. Attend $order et $dates (état => date). */
use App\Services\OrderFlow;

$labels = ['payee' => 'Payée', 'confirmee' => 'Acceptée par le producteur', 'prete' => 'Prête', 'remise_livreur' => 'Chez le livreur', 'livree' => 'Livrée'];
$reached = array_search($order['statut'], OrderFlow::STEPS, true);
if ($reached === false) { // litige ou annulée : dernière étape connue
    $reached = -1;
    foreach (OrderFlow::STEPS as $i => $step) {
        $reached = isset($dates[$step]) ? $i : $reached;
    }
}
?>
<ol class="agro-steps">
  <?php foreach (OrderFlow::STEPS as $i => $step): ?>
    <li class="<?= $i <= $reached ? 'done' : '' ?>"<?= $i === $reached ? ' aria-current="step"' : '' ?>>
      <strong><?= e($labels[$step]) ?></strong><?php if ($i <= $reached && isset($dates[$step])): ?> <small><?= e(format_date($dates[$step])) ?> à <?= e(date('H:i', strtotime($dates[$step]))) ?></small><?php endif; ?></li>
  <?php endforeach; ?>
</ol>
