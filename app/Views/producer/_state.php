<?php
use App\Models\Product;

[$class, $label] = [
    'en_ligne'   => ['ok', 'En ligne'],
    'epuise'     => ['warn', 'Épuisé'],
    'hors_ligne' => ['off', 'Hors ligne'],
    'suspendu'   => ['bad', "Suspendu par l'administrateur"],
][Product::state($product)];
?>
<span class="agro-pill agro-pill-<?= e($class) ?>"><?= e($label) ?></span>
