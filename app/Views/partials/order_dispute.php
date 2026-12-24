<?php /** Dernier litige et sa réponse. Attend $dispute (ou null). */ ?>
<?php if ($dispute): ?>
  <?php $open = in_array($dispute['statut'], ['ouvert', 'en_cours'], true); ?>
  <section class="agro-panel">
    <div class="agro-panel-head"><h2>Problème signalé</h2><span class="agro-pill agro-pill-<?= $open ? 'bad' : 'off' ?>"><?= $open ? 'En cours d\'examen' : 'Terminé' ?></span></div>
    <p class="agro-meta">Par <?= e($dispute['auteur']) ?>, le <?= e(format_date($dispute['cree_le'])) ?></p>
    <p class="agro-text"><?= nl2br(e($dispute['motif'])) ?></p>
    <?php if ($dispute['resolution']): ?><p class="agro-text mb-0"><strong>Décision d'AgroConnect :</strong> <?= nl2br(e($dispute['resolution'])) ?></p><?php endif; ?>
  </section>
<?php endif; ?>
