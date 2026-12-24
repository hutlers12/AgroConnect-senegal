<?php /** Filtres d'une liste de commandes. Attend $counts, $group, $tabsUrl. */ ?>
<div class="agro-chips">
  <?php foreach (['a_preparer' => 'À préparer', 'en_route' => 'En livraison', 'livrees' => 'Livrées', 'litiges' => 'Litiges', 'annulees' => 'Annulées', 'toutes' => 'Toutes'] as $key => $label): ?>
    <a class="<?= $group === $key ? 'active' : '' ?>" href="<?= e($tabsUrl) ?>?etat=<?= e($key) ?>"<?= $group === $key ? ' aria-current="true"' : '' ?>><?= e($label) ?> <span><?= (int) $counts[$key] ?></span></a>
  <?php endforeach; ?>
</div>
