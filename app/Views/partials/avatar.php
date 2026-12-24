<?php if (!empty($user['photo'])): ?><img class="agro-avatar" src="/uploads/<?= e($user['photo']) ?>" alt="">
<?php else: ?><span class="agro-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($user['nom'], 0, 1))) ?></span><?php endif; ?>
