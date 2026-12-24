<?php
use App\Core\Auth;

$user = Auth::user();
?>
<!doctype html>
<html lang="fr">
<head>
<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body>
<header class="agro-nav">
  <div class="container d-flex align-items-center justify-content-between gap-2 py-2">
    <?php $href = '/'; include __DIR__ . '/../partials/brand.php'; ?>
    <div class="d-flex align-items-center gap-2">
      <?php if ($user): ?>
        <a class="btn btn-primary" href="<?= e(Auth::homePath()) ?>">Mon espace</a>
      <?php else: ?>
        <a class="btn btn-link d-none d-sm-inline-block" href="/inscription">Créer un compte</a>
        <a class="btn btn-primary" href="/connexion">Se connecter</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="container py-4">
  <?php include __DIR__ . '/../partials/flash.php'; ?>
  <?= $content ?>
</main>

<footer class="container py-4 text-muted small">
  <?= e(config('app.name')) ?> · <a href="/credits">Crédits photos</a>
</footer>
</body>
</html>
