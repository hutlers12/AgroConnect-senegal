<div class="agro-form"><h1>Réglages</h1>
<form method="post" action="/admin/reglages" class="agro-panel"><?= csrf_field() ?>
  <?php foreach ($fields as $key => [$label, $min, $max, $unit, $help]): ?>
    <div class="mb-4"><label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
      <div class="input-group input-group-lg"><input class="form-control<?= error($key) ? ' is-invalid' : '' ?>" type="number" inputmode="numeric" id="<?= e($key) ?>" name="<?= e($key) ?>" value="<?= e(old($key, (string) $values[$key])) ?>" min="<?= (int) $min ?>" max="<?= (int) $max ?>" step="1" required>
        <span class="input-group-text"><?= e($unit) ?></span></div>
      <?php if (error($key)): ?><div class="invalid-feedback d-block"><?= e(error($key)) ?></div><?php endif; ?>
      <p class="agro-hint mt-1"><?= e($help) ?></p></div>
  <?php endforeach; ?>
  <button class="btn btn-primary btn-lg w-100" type="submit">Enregistrer</button>
</form></div>
