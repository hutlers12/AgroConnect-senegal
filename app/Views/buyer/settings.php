<div class="agro-form">
<h1>Paramètres</h1>
<form method="post" action="/acheteur/parametres" class="agro-panel">
  <h2 class="h5 mb-3">Changer mon mot de passe</h2>
  <?= csrf_field() ?>
  <?= form_field('mot_de_passe_actuel', 'Mot de passe actuel', 'password', ['autocomplete' => 'current-password', 'required' => 'required']) ?>
  <?= form_field('mot_de_passe', 'Nouveau mot de passe (8 caractères minimum)', 'password', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
  <?= form_field('mot_de_passe_confirmation', 'Répétez le nouveau mot de passe', 'password', ['autocomplete' => 'new-password', 'required' => 'required']) ?>
  <button class="btn btn-primary btn-lg w-100" type="submit">Changer le mot de passe</button>
</form>
</div>
