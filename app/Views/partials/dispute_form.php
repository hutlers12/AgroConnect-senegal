<?php /** Signaler un problème. Attend $canDispute et $disputeUrl. */ ?>
<?php if ($canDispute): ?>
  <details class="agro-panel agro-details">
    <summary><?= icon('exclamation-triangle') ?> Signaler un problème</summary>
    <form method="post" action="<?= e($disputeUrl) ?>" class="mt-3">
      <?= csrf_field() ?>
      <label class="form-label" for="motif">Que se passe-t-il ?</label>
      <textarea class="form-control mb-2" id="motif" name="motif" rows="3" minlength="10" maxlength="500" required></textarea>
      <button class="btn btn-danger w-100" type="submit">Envoyer à AgroConnect</button>
    </form>
  </details>
<?php endif; ?>
