<div class="row justify-content-center">
  <div class="col-12 col-sm-10 col-md-6 col-lg-5">
    <h1 class="h3 agro-title mb-1">Compte acheteur</h1>
    <p class="text-muted mb-4">Commandez directement auprès des producteurs sénégalais.</p>

    <form method="post" action="/inscription/acheteur" novalidate>
      <?= csrf_field() ?>
      <?php include __DIR__ . '/_honeypot.php'; ?>
      <?php include __DIR__ . '/_account_fields.php'; ?>
      <?php include __DIR__ . '/_password_fields.php'; ?>
      <button type="submit" class="btn btn-primary btn-lg w-100 mt-2">Créer mon compte</button>
    </form>

    <p class="text-center mt-3 mb-0">Déjà un compte ? <a href="/connexion">Se connecter</a></p>
  </div>
</div>
