<?php
use App\Core\Phone;

$tabs = ['en_attente' => 'À valider', 'valide' => 'Validés', 'refuse' => 'Refusés', 'suspendu' => 'Suspendus', 'tous' => 'Tous'];
$badge = ['en_attente' => 'warning', 'valide' => 'success', 'refuse' => 'danger', 'suspendu' => 'secondary'];
$labels = ['en_attente' => 'En attente', 'valide' => 'Validé', 'refuse' => 'Refusé', 'suspendu' => 'Suspendu'];
?>
<h1 class="h3 agro-title mb-3">Producteurs</h1>

<ul class="nav nav-tabs mb-3 flex-wrap">
  <?php foreach ($tabs as $key => $label): ?>
    <li class="nav-item">
      <a class="nav-link<?= $vue === $key ? ' active' : '' ?>" href="/admin/producteurs?statut=<?= e($key) ?>">
        <?= e($label) ?>
        <?php if ($key !== 'tous'): ?><span class="text-muted">(<?= (int) $counts[$key] ?>)</span><?php endif; ?>
      </a>
    </li>
  <?php endforeach; ?>
</ul>

<form method="get" action="/admin/producteurs" class="row g-2 mb-3">
  <input type="hidden" name="statut" value="<?= e($vue) ?>">
  <div class="col-12 col-sm-8 col-md-6">
    <input type="search" name="q" value="<?= e($q) ?>" class="form-control" maxlength="80"
           placeholder="Rechercher : nom, téléphone, commune, région, culture">
  </div>
  <div class="col-auto"><button class="btn btn-outline-secondary" type="submit">Rechercher</button></div>
</form>

<?php if (!$producers): ?>
  <div class="alert alert-light border">Aucun producteur dans cette vue.</div>
<?php endif; ?>

<div class="row g-3">
<?php foreach ($producers as $p): ?>
  <div class="col-12 col-lg-6">
    <div class="card h-100"><div class="card-body">
      <div class="d-flex justify-content-between align-items-start gap-2">
        <div>
          <h2 class="h5 mb-0"><?= e($p['nom']) ?></h2>
          <div class="text-muted small"><?= e(Phone::format($p['telephone'])) ?> · inscrit le <?= e(date('d/m/Y', strtotime($p['inscrit_le']))) ?></div>
        </div>
        <span class="badge text-bg-<?= e($badge[$p['statut_validation']]) ?>"><?= e($labels[$p['statut_validation']]) ?></span>
      </div>

      <dl class="row small mt-3 mb-2">
        <dt class="col-4">Région</dt><dd class="col-8"><?= e($p['region']) ?> · <?= e($p['commune']) ?><?= $p['village'] ? ' · ' . e($p['village']) : '' ?></dd>
        <dt class="col-4">Cultures</dt><dd class="col-8"><?= e($p['cultures']) ?></dd>
        <?php if ($p['motif_refus'] && in_array($p['statut_validation'], ['refuse', 'suspendu'], true)): ?>
          <dt class="col-4">Motif</dt><dd class="col-8"><?= e($p['motif_refus']) ?></dd>
        <?php endif; ?>
      </dl>

      <div class="d-flex flex-wrap gap-2 align-items-start">
        <?php $base = '/admin/producteurs/' . (int) $p['id']; $s = $p['statut_validation']; ?>

        <?php if (in_array($s, ['en_attente', 'refuse', 'suspendu'], true)): ?>
          <form method="post" action="<?= e($base) ?>/valider" class="m-0">
            <?= csrf_field() ?><input type="hidden" name="vue" value="<?= e($vue) ?>">
            <button class="btn btn-primary btn-sm" type="submit"><?= $s === 'suspendu' ? 'Réactiver' : 'Valider' ?></button>
          </form>
        <?php endif; ?>

        <?php if ($s === 'en_attente'): ?>
          <details class="agro-details">
            <summary class="btn btn-outline-danger btn-sm">Refuser…</summary>
            <form method="post" action="<?= e($base) ?>/refuser" class="mt-2">
              <?= csrf_field() ?><input type="hidden" name="vue" value="<?= e($vue) ?>">
              <input type="text" name="motif" class="form-control form-control-sm mb-1" maxlength="255" required placeholder="Motif du refus (obligatoire)">
              <button class="btn btn-danger btn-sm" type="submit">Confirmer le refus</button>
            </form>
          </details>
        <?php endif; ?>

        <?php if ($s === 'valide'): ?>
          <details class="agro-details">
            <summary class="btn btn-outline-secondary btn-sm">Suspendre…</summary>
            <form method="post" action="<?= e($base) ?>/suspendre" class="mt-2">
              <?= csrf_field() ?><input type="hidden" name="vue" value="<?= e($vue) ?>">
              <input type="text" name="motif" class="form-control form-control-sm mb-1" maxlength="255" required placeholder="Motif de la suspension (obligatoire)">
              <button class="btn btn-secondary btn-sm" type="submit">Confirmer la suspension</button>
            </form>
          </details>
        <?php endif; ?>
      </div>
    </div></div>
  </div>
<?php endforeach; ?>
</div>
<?php if (count($producers) >= 200): ?>
  <p class="text-muted small mt-3">Les 200 premiers résultats sont affichés : affinez avec la recherche.</p>
<?php endif; ?>
