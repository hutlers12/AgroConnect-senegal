<?php
[$class, $label] = [
    'en_attente_paiement' => ['warn', 'À payer'],
    'payee'               => ['info', 'Payée'],
    'confirmee'           => ['info', 'En préparation'],
    'prete'               => ['info', 'Prête'],
    'remise_livreur'      => ['info', 'En livraison'],
    'livree'              => ['ok', 'Livrée'],
    'annulee'             => ['off', 'Annulée'],
    'litige'              => ['bad', 'Litige'],
][$order['statut']];
?>
<span class="agro-pill agro-pill-<?= e($class) ?>"><?= e($label) ?></span>
