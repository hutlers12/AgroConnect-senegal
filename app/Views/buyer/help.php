<div class="agro-form"><h1>Aide</h1>
<section class="agro-panel">
  <h2 class="h5">Trouver un produit</h2>
  <p>Ouvrez le marché, cherchez un produit ou choisissez votre région en haut de la page.</p>
  <h2 class="h5">Être livré</h2>
  <p>Le tarif dépend de votre zone et il est compté une seule fois par panier.</p>
  <ul><?php foreach ($zones as $z): ?><li><?= e($z['nom']) ?> : <?= e(format_fcfa((int) $z['tarif'])) ?></li><?php endforeach; ?></ul>
  <h2 class="h5">Vendre sur AgroConnect</h2>
  <p>Un compte producteur est séparé du compte acheteur et demande un autre numéro de téléphone. Déconnectez-vous, puis choisissez « Créer un compte ».</p>
  <h2 class="h5">Photos</h2>
  <p class="mb-0"><a href="/credits">Voir les crédits des photos</a></p>
</section></div>
