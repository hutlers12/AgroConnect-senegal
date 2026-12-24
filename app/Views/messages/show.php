<div class="agro-form">
<a class="agro-back" href="<?= e($base) ?>"><?= icon('arrow-left') ?> Messages</a>
<h1><?= e($title) ?></h1>
<section class="agro-panel">
  <?php if (!$messages): ?><p class="agro-empty">Aucun message. Posez votre question ci-dessous.</p><?php endif; ?>
  <?php foreach ($messages as $m): ?>
    <div class="agro-msg<?= (int) $m['auteur_id'] === $me ? ' mine' : '' ?>"><span class="visually-hidden"><?= (int) $m['auteur_id'] === $me ? 'Vous' : e($title) ?> :</span>
      <p><?= nl2br(e($m['texte'])) ?></p><small><?= e(format_date($m['cree_le'])) ?>, <?= e(date('H:i', strtotime($m['cree_le']))) ?></small></div>
  <?php endforeach; ?>
  <?php if ($canWrite): ?>
  <form method="post" action="<?= e($base) ?>/<?= (int) $id ?>" class="mt-3" id="fin" data-once>
    <?= csrf_field() ?>
    <label class="form-label" for="texte">Votre message</label>
    <textarea class="form-control mb-2" id="texte" name="texte" rows="3" maxlength="1000" required><?= e(old('texte')) ?></textarea>
    <button class="btn btn-primary w-100" type="submit">Envoyer</button>
  </form>
  <?php endif; ?>
</section>
<p class="agro-hint mt-2">Pour votre sécurité, payez toujours dans AgroConnect et ne donnez jamais votre code secret.</p>
</div>
