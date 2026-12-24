<div class="row justify-content-center">
  <div class="col-12 col-sm-10 col-md-6 col-lg-4">
    <h1 class="h3 agro-title mb-3">Connexion</h1>
    <form method="post" action="/connexion" novalidate>
      <?= csrf_field() ?>

      <div class="mb-3">
        <label for="telephone" class="form-label fw-semibold">Numéro de téléphone</label>
        <input type="tel" inputmode="tel" autocomplete="tel" id="telephone" name="telephone"
               class="form-control form-control-lg<?= error('telephone') ? ' is-invalid' : '' ?>"
               value="<?= e(old('telephone')) ?>" placeholder="77 123 45 67" required>
        <?php if ($m = error('telephone')): ?><div class="invalid-feedback"><?= e($m) ?></div><?php endif; ?>
      </div>

      <div class="mb-4">
        <label for="mot_de_passe" class="form-label fw-semibold">Mot de passe</label>
        <input type="password" autocomplete="current-password" id="mot_de_passe" name="mot_de_passe"
               class="form-control form-control-lg<?= error('mot_de_passe') ? ' is-invalid' : '' ?>" required>
        <?php if ($m = error('mot_de_passe')): ?><div class="invalid-feedback"><?= e($m) ?></div><?php endif; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-lg w-100">Se connecter</button>
    </form>
    <p class="text-center mt-3 mb-0">Pas encore de compte ? <a href="/inscription">Créer un compte</a></p>
  </div>
</div>
