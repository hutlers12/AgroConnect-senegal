<div class="row justify-content-center">
  <div class="col-12 col-sm-10 col-md-6 col-lg-5">
    <h1 class="h3 agro-title mb-1">Compte producteur</h1>
    <p class="text-muted mb-4">Après votre inscription, l'administrateur vérifie votre compte avant que vous puissiez publier vos récoltes.</p>

    <form method="post" action="/inscription/producteur" novalidate>
      <?= csrf_field() ?>
      <?php include __DIR__ . '/_honeypot.php'; ?>
      <?php include __DIR__ . '/_account_fields.php'; ?>

      <?= form_select('region', 'Région', $regions, 'Choisir ma région') ?>
      <?= form_field('commune', 'Commune', 'text', ['placeholder' => 'Ex. Notto, Potou, Pout', 'required' => 'required']) ?>
      <?= form_field('village', 'Village (facultatif)') ?>
      <?= form_field('cultures', 'Mes cultures', 'text', ['placeholder' => 'Ex. tomate, oignon, mangue', 'required' => 'required']) ?>

      <?php include __DIR__ . '/_password_fields.php'; ?>
      <button type="submit" class="btn btn-primary btn-lg w-100 mt-2">Créer mon compte</button>
    </form>

    <p class="text-center mt-3 mb-0">Déjà un compte ? <a href="/connexion">Se connecter</a></p>
  </div>
</div>
