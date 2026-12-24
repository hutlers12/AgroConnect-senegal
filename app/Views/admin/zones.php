<h1 class="h3 agro-title mb-3">Zones de livraison et tarifs</h1>

<form method="post" action="/admin/zones" class="row g-2 align-items-end mb-4">
  <?= csrf_field() ?>
  <div class="col-12 col-sm-5"><label class="form-label fw-semibold" for="new-nom">Nouvelle zone</label>
    <input id="new-nom" name="nom" class="form-control" maxlength="80" required placeholder="Ex. Keur Massar"></div>
  <div class="col-6 col-sm-3"><label class="form-label fw-semibold" for="new-tarif">Tarif (FCFA)</label>
    <input id="new-tarif" name="tarif" type="number" inputmode="numeric" min="0" max="50000" step="1" required class="form-control" placeholder="2000"></div>
  <div class="col-6 col-sm-auto"><button class="btn btn-primary" type="submit">Ajouter</button></div>
</form>

<div class="table-responsive">
<table class="table align-middle bg-white">
  <thead><tr><th colspan="2">Zone et tarif (FCFA)</th><th>État</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($zones as $z): ?>
    <tr>
      <td colspan="2">
        <form method="post" action="/admin/zones/<?= (int) $z['id'] ?>" class="d-flex gap-2 m-0">
          <?= csrf_field() ?>
          <input name="nom" value="<?= e($z['nom']) ?>" class="form-control form-control-sm" maxlength="80" required aria-label="Nom de la zone">
          <input name="tarif" type="number" inputmode="numeric" min="0" max="50000" value="<?= (int) $z['tarif'] ?>" class="form-control form-control-sm agro-w-price" required aria-label="Tarif">
          <button class="btn btn-outline-primary btn-sm" type="submit">Enregistrer</button>
        </form>
      </td>
      <td><span class="badge text-bg-<?= $z['actif'] ? 'success' : 'secondary' ?>"><?= $z['actif'] ? 'Active' : 'Désactivée' ?></span></td>
      <td>
        <form method="post" action="/admin/zones/<?= (int) $z['id'] ?>/etat" class="m-0">
          <?= csrf_field() ?><input type="hidden" name="actif" value="<?= $z['actif'] ? '0' : '1' ?>">
          <button class="btn btn-outline-secondary btn-sm" type="submit"><?= $z['actif'] ? 'Désactiver' : 'Activer' ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="text-muted small">Le tarif est facturé une seule fois par panier. Un changement de tarif ne touche pas les commandes déjà passées.</p>
