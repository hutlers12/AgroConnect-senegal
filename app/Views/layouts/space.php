<?php
use App\Core\{Auth, Session};
use App\Services\SpaceBadges;

$user = Auth::user();
$role = (string) $user['role'];
$isBuyer = $role === 'acheteur';
$roleLabel = ['producteur' => 'Producteur', 'acheteur' => 'Acheteur', 'admin' => 'Administrateur'][$role];
$nav = (array) config('navigation.' . $role, []);
$home = Auth::homePath();
$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = '/' . trim((string) parse_url($uri, PHP_URL_PATH), '/');
$isActive = static fn (string $href): bool => $path === $href || ($href !== $home && str_starts_with($path, $href . '/'));
$badges = SpaceBadges::for($role, (int) $user['id']);
$badge = static fn (string $href): string => ($badges[$href] ?? 0) > 0 ? '<span class="agro-count">' . (int) $badges[$href] . '</span>' : '';
?>
<!doctype html>
<html lang="fr">
<head>
<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="agro-space<?= $isBuyer ? ' agro-has-search' : '' ?>">
<a class="visually-hidden-focusable agro-skip" href="#contenu">Aller au contenu</a>

<header class="agro-top">
  <?php $href = $home; include __DIR__ . '/../partials/brand.php'; ?>
  <?php if ($isBuyer): ?>
    <form class="agro-search" action="/acheteur/marche" role="search">
      <?= icon('search') ?>
      <input class="form-control" type="search" name="q" maxlength="80" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" placeholder="Rechercher" aria-label="Rechercher un produit ou un producteur">
    </form>
    <form class="agro-region" method="post" action="/acheteur/region" data-auto>
      <?= csrf_field() ?><input type="hidden" name="retour" value="<?= e($path) ?>">
      <?= icon('geo-alt') ?>
      <select class="form-select" name="region" aria-label="Région">
        <option value="">Tout le Sénégal</option>
        <?php foreach ((array) config('agro.regions') as $r): ?>
          <option<?= Session::get('region') === $r ? ' selected' : '' ?>><?= e($r) ?></option>
        <?php endforeach; ?>
      </select>
      <noscript><button class="btn btn-light" type="submit">OK</button></noscript>
    </form>
  <?php endif; ?>
  <div class="agro-top-right">
    <?php if ($isBuyer): ?>
      <a class="agro-icon-btn" href="/acheteur/panier" aria-label="Mon panier"><?= icon('cart3') ?><?= $badge('/acheteur/panier') ?></a>
      <a class="agro-icon-btn agro-wide" href="/acheteur/notifications" aria-label="Notifications"><?= icon('bell') ?><?= $badge('/acheteur/notifications') ?></a>
    <?php endif; ?>
    <details class="agro-menu">
      <summary aria-label="Menu du compte">
        <?php include __DIR__ . '/../partials/avatar.php'; ?>
        <span class="agro-top-name"><strong><?= e($user['nom']) ?></strong><small><?= e($roleLabel) ?></small></span>
        <?= icon('chevron-down') ?>
      </summary>
      <div class="agro-menu-list">
        <?php foreach ($nav as [$href, $label, $iconName, $opt]): ?>
          <?php if ($href !== '' && !isset($opt['mobile'])): ?>
            <a href="<?= e($href) ?>"><?= icon($iconName) ?><?= e($label) ?><?= $badge($href) ?></a>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($isBuyer): ?><a href="/acheteur/aide"><?= icon('question-circle') ?>Aide</a><?php endif; ?>
        <form method="post" action="/deconnexion"><?= csrf_field() ?><button type="submit"><?= icon('box-arrow-right') ?>Déconnexion</button></form>
      </div>
    </details>
  </div>
</header>

<aside class="agro-side">
  <nav aria-label="Menu principal">
    <?php foreach ($nav as [$href, $label, $iconName, $opt]): ?>
      <?php if ($opt['soon'] ?? false): ?>
        <span class="agro-side-link agro-soon"><?= icon($iconName) ?><span><?= e($label) ?></span><small>Bientôt</small></span>
      <?php else: ?>
        <a class="agro-side-link<?= $isActive($href) ? ' active' : '' ?>" href="<?= e($href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>>
          <?= icon($iconName) ?><span><?= e($label) ?></span><?= $badge($href) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="/deconnexion">
    <?= csrf_field() ?>
    <button type="submit" class="agro-side-link"><?= icon('box-arrow-right') ?><span>Déconnexion</span></button>
  </form>
</aside>

<main id="contenu" class="agro-main">
  <?php include __DIR__ . '/../partials/flash.php'; ?>
  <?= $content ?>
</main>

<nav class="agro-tabs" aria-label="Menu principal">
  <?php foreach ($nav as [$href, $label, $iconName, $opt]): ?>
    <?php if (isset($opt['mobile'])): ?>
      <a class="<?= $isActive($href) ? 'active' : '' ?>" href="<?= e($href) ?>"<?= $isActive($href) ? ' aria-current="page"' : '' ?>>
        <?= icon($iconName) ?><span><?= e($opt['mobile']) ?></span><?= $badge($href) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>
</body>
</html>
