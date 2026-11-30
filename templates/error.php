<?php
/** @var Rodokmen\Site\View\View $v */
/** @var string|null $back where the button leads (the start of a share link for its guest) */
$back ??= '/';
?>
<section class="empty">
    <h1><?= $v->e($title) ?></h1>
    <p><?= $v->e($message) ?></p>
    <p><a class="btn" href="<?= $v->e($back) ?>">Zpět na úvod</a></p>
</section>
