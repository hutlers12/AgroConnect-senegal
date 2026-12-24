<?php use App\Core\Phone; ?>
<div class="agro-form">
<h1>Mon profil</h1>
<form method="post" action="/acheteur/profil" enctype="multipart/form-data" class="agro-panel">
  <?= csrf_field() ?>
  <div class="agro-profile"><?php include __DIR__ . '/../partials/avatar.php'; ?>
    <div class="flex-grow-1"><label class="form-label" for="photo">Photo <small>(facultatif)</small></label>
      <input class="form-control" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
      <?php if ($m = error('photo')): ?><div class="invalid-feedback d-block"><?= e($m) ?></div><?php endif; ?></div></div>
  <div class="mb-3"><label class="form-label" for="nom">Nom</label>
    <input class="form-control form-control-lg<?= error('nom') ? ' is-invalid' : '' ?>" id="nom" name="nom" value="<?= e(old('nom', $user['nom'])) ?>" minlength="2" maxlength="120" required>
    <?php if ($m = error('nom')): ?><div class="invalid-feedback"><?= e($m) ?></div><?php endif; ?></div>
  <p class="agro-hint mb-3">Téléphone : <?= e(Phone::format($user['telephone'])) ?>. C'est votre identifiant de connexion.</p>
  <button class="btn btn-primary btn-lg w-100" type="submit">Enregistrer</button>
</form>
</div>
