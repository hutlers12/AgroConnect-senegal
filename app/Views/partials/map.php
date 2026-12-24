<?php
/** Carte des régions. Attend $regions (région => nombre de producteurs). Chaque région mène au marché. */
$map = (array) config('carte');
?>
<svg class="agro-map" viewBox="0 0 <?= (int) $map['largeur'] ?> <?= (int) $map['hauteur'] ?>" role="img" aria-label="Carte du Sénégal : producteurs par région">
  <?php foreach ($map['regions'] as $name => $r): ?>
    <path class="<?= isset($regions[$name]) ? 'on' : '' ?>" d="<?= e($r['contour']) ?>"><title><?= e($name) ?> : <?= (int) ($regions[$name] ?? 0) ?> producteur<?= ($regions[$name] ?? 0) > 1 ? 's' : '' ?></title></path>
  <?php endforeach; ?>
  <?php foreach ($map['regions'] as $name => $r): ?>
    <?php if (isset($regions[$name])): ?>
      <g><circle cx="<?= (int) $r['x'] ?>" cy="<?= (int) $r['y'] ?>" r="17"/><text class="n" x="<?= (int) $r['x'] ?>" y="<?= (int) $r['y'] + 6 ?>"><?= (int) $regions[$name] ?></text></g>
    <?php elseif ($name !== 'Dakar'): ?>
      <text x="<?= (int) $r['x'] ?>" y="<?= (int) $r['y'] + 4 ?>"><?= e($name) ?></text>
    <?php endif; ?>
  <?php endforeach; ?>
</svg>
<ul class="agro-map-list">
  <?php foreach ($regions as $name => $n): ?>
    <li><a href="/acheteur/marche?region=<?= e(rawurlencode($name)) ?>"><span><?= e($name) ?></span><strong><?= (int) $n ?> producteur<?= $n > 1 ? 's' : '' ?></strong></a></li>
  <?php endforeach; ?>
</ul>
