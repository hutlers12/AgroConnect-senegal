<?php
/** Montants par jour. Attend $series (date => FCFA), $days (7 ou 30), $chartTitle, $chartUrl. */
$max = max(1, ...array_values($series));
$step = 10 ** ((int) floor(log10($max)) - 1);
foreach ([1, 2.5, 5, 10, 25] as $m) {
    if ($step * $m * 4 >= $max) {
        $step *= $m;
        break;
    }
}
$step = max(250, (int) ceil($step));
$top = $step * 4;
$total = array_sum($series);
$w = 100 / count($series);
$names = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
$short = static fn (string $d): string => $days === 7 ? $names[(int) date('w', strtotime($d))] : date('d/m', strtotime($d));
$dates = array_keys($series);
?>
<section class="agro-panel">
  <div class="agro-panel-head">
    <h2><?= e($chartTitle) ?></h2>
    <nav class="agro-period" aria-label="Période">
      <a href="<?= e($chartUrl) ?>"<?= $days === 7 ? ' aria-current="true"' : '' ?>>7 jours</a>
      <a href="<?= e($chartUrl) ?>?periode=30"<?= $days === 30 ? ' aria-current="true"' : '' ?>>30 jours</a>
    </nav>
  </div>
  <p class="agro-chart-total"><strong><?= e(format_fcfa($total)) ?></strong> sur <?= (int) $days ?> jours</p>
  <?php if ($total === 0): ?>
    <p class="agro-empty">Aucun montant sur cette période.</p>
  <?php else: ?>
  <div class="agro-chart" data-chart aria-hidden="true">
    <div class="agro-chart-y"><?php for ($i = 4; $i >= 0; $i--): ?><span><?= e(format_int($step * $i)) ?></span><?php endfor; ?></div>
    <div class="agro-chart-plot">
      <svg viewBox="0 0 100 100" preserveAspectRatio="none">
        <?php for ($i = 0; $i <= 4; $i++): ?><line x1="0" x2="100" y1="<?= $i * 25 ?>" y2="<?= $i * 25 ?>"/><?php endfor; ?>
        <?php foreach ($dates as $i => $d): ?>
          <?php $h = 100 * $series[$d] / $top; $bar = $w * ($days === 7 ? .36 : .6); ?>
          <g data-label="<?= e(format_fcfa($series[$d])) ?>" data-day="<?= e(format_date($d)) ?>">
            <rect class="hit" x="<?= round($i * $w, 3) ?>" y="0" width="<?= round($w, 3) ?>" height="100"/>
            <rect class="bar" x="<?= round($i * $w + ($w - $bar) / 2, 3) ?>" y="<?= round(100 - $h, 3) ?>" width="<?= round($bar, 3) ?>" height="<?= round($h, 3) ?>"/>
          </g>
        <?php endforeach; ?>
      </svg>
      <div class="agro-tip" hidden></div>
    </div>
    <div class="agro-chart-x agro-chart-x-<?= (int) $days ?>">
      <?php foreach ($dates as $i => $d): ?><?php if ($days === 7 || $i % 7 === 1): ?><span><?= e($short($d)) ?></span><?php endif; ?><?php endforeach; ?>
    </div>
  </div>
  <table class="visually-hidden"><caption><?= e($chartTitle) ?></caption>
    <tr><th>Jour</th><th>Montant</th></tr>
    <?php foreach ($series as $d => $v): ?><tr><td><?= e(format_date($d)) ?></td><td><?= e(format_fcfa($v)) ?></td></tr><?php endforeach; ?>
  </table>
  <?php endif; ?>
</section>
