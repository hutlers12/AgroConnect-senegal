<?php use App\Core\Phone; ?>
<div class="agro-head"><div><h1>Reversements</h1><p>Argent des commandes livrées, à envoyer aux producteurs</p></div></div>
<section class="agro-panel mb-3">
  <div class="agro-panel-head"><h2>À envoyer</h2></div>
  <?php if (!$due): ?><p class="agro-empty">Tout est à jour.</p><?php endif; ?>
  <?php foreach ($due as $d): ?>
    <div class="agro-row agro-pay-row">
      <span class="agro-row-text"><strong><?= e($d['nom']) ?></strong><span><?= e(Phone::format($d['telephone'])) ?>, <?= (int) $d['nb'] ?> commande<?= $d['nb'] > 1 ? 's' : '' ?>, depuis le <?= e(format_date($d['depuis'])) ?></span></span>
      <span class="agro-num"><?= e(format_fcfa((int) $d['montant'])) ?></span>
      <form method="post" action="/admin/reversements/<?= (int) $d['producteur_id'] ?>" class="agro-pay"><?= csrf_field() ?><input type="hidden" name="montant" value="<?= (int) $d['montant'] ?>">
        <input class="form-control" name="reference" minlength="3" maxlength="80" placeholder="Référence" aria-label="Référence du transfert à <?= e($d['nom']) ?>" required>
        <button class="btn btn-primary" type="submit">Marquer envoyé</button></form>
    </div>
  <?php endforeach; ?>
  <?php if ($due): ?><p class="agro-hint mt-2">Envoyez d'abord l'argent avec votre application Wave ou Orange Money, puis notez ici la référence.</p><?php endif; ?>
</section>
<section class="agro-panel">
  <div class="agro-panel-head"><h2>Déjà envoyé</h2></div>
  <?php if (!$transfers): ?><p class="agro-empty">Aucun envoi enregistré.</p><?php endif; ?>
  <?php foreach ($transfers as $t): ?>
    <div class="agro-row"><span class="agro-row-text"><strong><?= e($t['nom']) ?></strong><span><?= e(format_date((string) $t['le'])) ?>, référence <?= e((string) $t['reference_transfert']) ?>, <?= (int) $t['nb'] ?> commande<?= $t['nb'] > 1 ? 's' : '' ?></span></span>
      <span class="agro-num"><?= e(format_fcfa((int) $t['montant'])) ?></span></div>
  <?php endforeach; ?>
</section>
