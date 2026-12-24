<h1 class="h3 agro-title mb-3">Catégories de produits</h1>

<form method="post" action="/admin/categories" class="row g-2 align-items-end mb-4">
  <?= csrf_field() ?>
  <div class="col-12 col-sm-5"><label class="form-label fw-semibold" for="new-nom">Nouvelle catégorie</label>
    <input id="new-nom" name="nom" class="form-control" maxlength="60" required placeholder="Ex. Légumineuses"></div>
  <div class="col-6 col-sm-2"><label class="form-label fw-semibold" for="new-ordre">Ordre</label>
    <input id="new-ordre" name="ordre" type="number" min="0" max="999" value="0" class="form-control"></div>
  <div class="col-6 col-sm-auto"><button class="btn btn-primary" type="submit">Ajouter</button></div>
</form>

<div class="table-responsive">
<table class="table align-middle bg-white">
  <thead><tr><th>Nom</th><th class="agro-w-order">Ordre</th><th>Produits</th><th>État</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($categories as $c): ?>
    <tr>
      <td colspan="2">
        <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>" class="d-flex gap-2 m-0">
          <?= csrf_field() ?>
          <input name="nom" value="<?= e($c['nom']) ?>" class="form-control form-control-sm" maxlength="60" required aria-label="Nom">
          <input name="ordre" type="number" min="0" max="999" value="<?= (int) $c['ordre'] ?>" class="form-control form-control-sm agro-w-order" aria-label="Ordre">
          <button class="btn btn-outline-primary btn-sm" type="submit">Enregistrer</button>
        </form>
      </td>
      <td><?= (int) $c['nb_produits'] ?></td>
      <td><span class="badge text-bg-<?= $c['actif'] ? 'success' : 'secondary' ?>"><?= $c['actif'] ? 'Active' : 'Désactivée' ?></span></td>
      <td>
        <form method="post" action="/admin/categories/<?= (int) $c['id'] ?>/etat" class="m-0">
          <?= csrf_field() ?><input type="hidden" name="actif" value="<?= $c['actif'] ? '0' : '1' ?>">
          <button class="btn btn-outline-secondary btn-sm" type="submit"><?= $c['actif'] ? 'Désactiver' : 'Activer' ?></button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<p class="text-muted small">Une catégorie n'est jamais supprimée : on la désactive, et les produits existants la gardent.</p>
