<?php
use App\Models\Product;

$isNew = $product === null;
$val = static fn (string $key, string $default = ''): string => old($key, (string) ($product[$key] ?? $default));
$unit = $val('unite', 'kg');
$category = $val('categorie_id');
$invalid = static fn (string $key): string => error($key) ? ' is-invalid' : '';
$message = static fn (string $key): string => ($m = error($key)) ? '<div class="invalid-feedback d-block">' . e($m) . '</div>' : '';
?>
<div class="agro-form">
<h1><?= e($title) ?></h1>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" data-once>
  <?= csrf_field() ?>
  <?php if (!$isNew): ?><input type="hidden" name="stock_vu" value="<?= (int) $product['quantite_disponible'] ?>"><?php endif; ?>

  <div class="mb-4">
    <label class="agro-upload" for="photo" data-photo>
      <?php if (!$isNew && $product['photo']): ?><img src="/uploads/<?= e($product['photo']) ?>" alt="Photo actuelle"><?php endif; ?>
      <span class="agro-upload-text"><?= icon('camera') ?><strong><?= !$isNew && $product['photo'] ? 'Changer la photo' : 'Ajouter une photo' ?></strong><small>Facultatif, mais une photo aide à vendre</small></span>
    </label>
    <input class="visually-hidden" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
    <?= $message('photo') ?>
  </div>

  <div class="mb-4">
    <label class="form-label" for="nom">Produit</label>
    <input class="form-control form-control-lg<?= $invalid('nom') ?>" id="nom" name="nom" value="<?= e($val('nom')) ?>" minlength="2" maxlength="120" placeholder="Ex. Tomates fraîches" required>
    <?= $message('nom') ?>
  </div>

  <fieldset class="mb-4">
    <legend class="form-label">Catégorie</legend>
    <div class="agro-choices">
      <?php foreach ($categories as $c): ?>
        <label><input type="radio" name="categorie_id" value="<?= (int) $c['id'] ?>"<?= $category === (string) $c['id'] ? ' checked' : '' ?> required><span><?= e($c['nom']) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?= $message('categorie_id') ?>
  </fieldset>

  <fieldset class="mb-4">
    <legend class="form-label">Vendu par</legend>
    <div class="agro-choices">
      <?php foreach (Product::UNITS as $u): ?>
        <label><input type="radio" name="unite" value="<?= e($u) ?>"<?= $unit === $u ? ' checked' : '' ?> required><span><?= e($u) ?></span></label>
      <?php endforeach; ?>
    </div>
    <?= $message('unite') ?>
  </fieldset>

  <div class="row g-3 mb-4">
    <div class="col-6">
      <label class="form-label" for="quantite_disponible">Quantité</label>
      <input class="form-control form-control-lg<?= $invalid('quantite_disponible') ?>" type="number" inputmode="numeric" id="quantite_disponible" name="quantite_disponible"
             value="<?= e($val('quantite_disponible')) ?>" min="<?= $isNew ? 1 : (int) $product['quantite_reservee'] ?>" max="1000000" step="1" required>
      <?= $message('quantite_disponible') ?>
    </div>
    <div class="col-6">
      <label class="form-label" for="prix_unitaire">Prix <span data-unit-label>par <?= e($unit) ?></span></label>
      <div class="input-group input-group-lg">
        <input class="form-control<?= $invalid('prix_unitaire') ?>" type="number" inputmode="numeric" id="prix_unitaire" name="prix_unitaire"
               value="<?= e($val('prix_unitaire')) ?>" min="1" max="1000000" step="1" required>
        <span class="input-group-text">F</span>
      </div>
      <?= $message('prix_unitaire') ?>
    </div>
    <?php if ($commission !== null): ?>
      <p class="col-12 agro-hint" data-net data-rate="<?= e($commission) ?>">La commission d'AgroConnect est de <?= e(str_replace('.', ',', (string) $commission)) ?> %.</p>
    <?php endif; ?>
  </div>

  <div class="mb-4">
    <label class="form-label" for="prix_barre">Prix avant promotion <small>(facultatif)</small></label>
    <div class="input-group input-group-lg">
      <input class="form-control<?= $invalid('prix_barre') ?>" type="number" inputmode="numeric" id="prix_barre" name="prix_barre" value="<?= e($val('prix_barre')) ?>" min="1" max="1000000" step="1">
      <span class="input-group-text">F</span>
    </div>
    <p class="agro-hint">À remplir seulement si vous baissez votre prix : l'ancien prix sera barré.</p>
    <?= $message('prix_barre') ?>
  </div>

  <label class="agro-check mb-4"><input type="checkbox" name="bio" value="1"<?= $val('bio') === '1' ? ' checked' : '' ?>>
    <span><strong>Produit bio</strong><small>Cultivé sans engrais ni pesticides chimiques</small></span></label>

  <div class="mb-4">
    <label class="form-label" for="date_disponibilite">Disponible à partir du</label>
    <input class="form-control form-control-lg<?= $invalid('date_disponibilite') ?>" type="date" id="date_disponibilite" name="date_disponibilite"
           value="<?= e($val('date_disponibilite', date('Y-m-d'))) ?>" max="<?= e(date('Y-m-d', strtotime('+1 year'))) ?>" required>
    <?= $message('date_disponibilite') ?>
  </div>

  <div class="mb-4">
    <label class="form-label" for="description">Description <small>(facultatif)</small></label>
    <textarea class="form-control<?= $invalid('description') ?>" id="description" name="description" rows="3" maxlength="1000" placeholder="Ex. Cultivées à Notto, récolte de la semaine"><?= e($val('description')) ?></textarea>
    <?= $message('description') ?>
  </div>

  <button class="btn btn-primary btn-lg w-100" type="submit"><?= $isNew ? 'Publier' : 'Enregistrer' ?></button>
  <a class="btn btn-link w-100 mt-2" href="/producteur/produits">Annuler</a>
</form>
</div>
