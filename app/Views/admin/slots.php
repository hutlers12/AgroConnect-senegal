<h1 class="h3 agro-title mb-3">Créneaux de livraison</h1>

<form method="post" action="/admin/creneaux" class="row g-2 align-items-end mb-4">
  <?= csrf_field() ?>
  <div class="col-6 col-sm-3"><label class="form-label fw-semibold" for="debut">De</label>
    <input id="debut" name="heure_debut" type="time" required class="form-control"></div>
  <div class="col-6 col-sm-3"><label class="form-label fw-semibold" for="fin">À</label>
    <input id="fin" name="heure_fin" type="time" required class="form-control"></div>
  <div class="col-12 col-sm-auto"><button class="btn btn-primary" type="submit">Ajouter</button></div>
</form>

<div class="table-responsive">
<table class="table align-middle bg-white">
  <thead><tr><th>Créneau</th><th>État</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($slots as $s): ?>
    <tr>
      <td class="fw-semibold"><?= e($s['libelle']) ?></td>
      <td><span class="badge text-bg-<?= $s['actif'] ? 'success' : 'secondary' ?>"><?= $s['actif'] ? 'Actif' : 'Désactivé' ?></span></td>
      <td>
        <form method="post" action="/admin/creneaux/<?= (int) $s['id'] ?>/etat" class="m-0">
          <?= csrf_field() ?><input type="hidden" name="actif" value="<?= $s['actif'] ? '0' : '1' ?>">
          <button class="btn btn-outline-secondary btn-sm" type="submit"><?= $s['actif'] ? 'Désactiver' : 'Activer' ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
