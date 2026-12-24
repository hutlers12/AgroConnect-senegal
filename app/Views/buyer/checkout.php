<?php
use App\Models\Payment;

$message = static fn (string $key): string => ($m = error($key)) ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
$weekdays = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$fee = 0;
foreach ($zones as $z) {
    $fee = (int) $z['id'] === $zoneId ? (int) $z['tarif'] : $fee;
}
$day = old('date_livraison', $days[0]);
$slotId = old('creneau_id', (string) ($slots[0]['id'] ?? ''));
$operator = old('operateur', 'wave');
?>
<a class="agro-back" href="/acheteur/panier"><?= icon('arrow-left') ?> Mon panier</a>
<div class="agro-head"><h1>Commander</h1></div>
<?php if (!$zones || !$slots): ?>
  <div class="alert alert-warning">La livraison n'est pas ouverte pour le moment. Votre panier est gardé.</div>
<?php else: ?>
<form method="post" action="/acheteur/commander" class="agro-cols" data-once data-checkout="<?= (int) $totals['subtotal'] ?>">
  <?= csrf_field() ?>
  <div class="agro-stack">
    <section class="agro-panel">
      <div class="agro-panel-head"><h2>Livraison</h2></div>
      <div class="mb-3">
        <label class="form-label" for="zone_id">Zone à Dakar</label>
        <select class="form-select form-select-lg<?= error('zone_id') ? ' is-invalid' : '' ?>" id="zone_id" name="zone_id" required>
          <option value="">Choisir ma zone</option>
          <?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>" data-fee="<?= (int) $z['tarif'] ?>"<?= (int) $z['id'] === $zoneId ? ' selected' : '' ?>><?= e($z['nom']) ?> (<?= e(format_fcfa((int) $z['tarif'])) ?>)</option><?php endforeach; ?>
        </select>
        <?= $message('zone_id') ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="adresse">Adresse</label>
        <input class="form-control form-control-lg<?= error('adresse') ? ' is-invalid' : '' ?>" id="adresse" name="adresse" value="<?= e(old('adresse', $address)) ?>" minlength="5" maxlength="255" autocomplete="street-address" placeholder="Rue, numéro, repère" required>
        <?= $message('adresse') ?>
      </div>
      <fieldset class="mb-3">
        <legend class="form-label">Jour</legend>
        <div class="agro-choices"><?php foreach ($days as $d): ?>
          <label><input type="radio" name="date_livraison" value="<?= e($d) ?>"<?= $day === $d ? ' checked' : '' ?> required><span><?= e(ucfirst($weekdays[(int) date('w', strtotime($d))])) ?> <?= e(date('j/m', strtotime($d))) ?></span></label>
        <?php endforeach; ?></div>
        <?= $message('date_livraison') ?>
      </fieldset>
      <fieldset>
        <legend class="form-label">Heure</legend>
        <div class="agro-choices"><?php foreach ($slots as $s): ?>
          <label><input type="radio" name="creneau_id" value="<?= (int) $s['id'] ?>"<?= $slotId === (string) $s['id'] ? ' checked' : '' ?> required><span><?= e($s['libelle']) ?></span></label>
        <?php endforeach; ?></div>
        <?= $message('creneau_id') ?>
      </fieldset>
    </section>
    <section class="agro-panel">
      <div class="agro-panel-head"><h2>Paiement</h2></div>
      <fieldset class="mb-3">
        <legend class="form-label">Moyen de paiement</legend>
        <div class="agro-choices"><?php foreach (Payment::OPERATORS as $key => $label): ?>
          <label><input type="radio" name="operateur" value="<?= e($key) ?>"<?= $operator === $key ? ' checked' : '' ?> required><span><?= e($label) ?></span></label>
        <?php endforeach; ?></div>
        <?= $message('operateur') ?>
      </fieldset>
      <label class="form-label" for="telephone">Numéro qui paie</label>
      <input class="form-control form-control-lg<?= error('telephone') ? ' is-invalid' : '' ?>" type="tel" id="telephone" name="telephone" value="<?= e(old('telephone', $phone)) ?>" autocomplete="tel" required>
      <?= $message('telephone') ?>
    </section>
  </div>
  <section class="agro-panel agro-summary">
    <div class="agro-panel-head"><h2>Votre commande</h2></div>
    <?php foreach ($lines as $l): ?>
      <div class="agro-row"><span class="agro-row-text"><strong><?= e($l['nom']) ?></strong><span><?= e(format_quantity((int) $l['quantite'], $l['unite'])) ?>, <?= e($l['producteur']) ?></span></span>
        <span class="agro-num"><?= e(format_fcfa((int) $l['quantite'] * (int) $l['prix_unitaire'])) ?></span></div>
    <?php endforeach; ?>
    <dl class="agro-sum">
      <dt>Produits</dt><dd><?= e(format_fcfa($totals['subtotal'])) ?></dd>
      <dt>Livraison</dt><dd data-fee-out><?= $zoneId ? e(format_fcfa($fee)) : 'à choisir' ?></dd>
      <dt class="t">Total</dt><dd class="t" data-total-out><?= e(format_fcfa($totals['subtotal'] + $fee)) ?></dd>
    </dl>
    <input type="hidden" name="sous_total_attendu" value="<?= (int) $totals['subtotal'] ?>">
    <button class="btn btn-primary btn-lg w-100" type="submit">Continuer vers le paiement</button>
    <p class="agro-hint mt-2">Les produits vous sont réservés pendant <?= (int) $minutes ?> minutes, le temps de payer.</p>
  </section>
</form>
<?php endif; ?>
