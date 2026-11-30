<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Data\Repository $repo */
/** @var string|null $login the login form leading back to the requested page */
$throttled ??= false;
$login ??= '/prihlaseni';
?>
<div class="login">
    <section class="login-card">
        <svg class="login-mark" viewBox="0 0 32 32" aria-hidden="true"><path d="M16 29V15M16 15c0-5 3-8 8-9M16 15c0-5-3-8-8-9M16 20c0-3 2-5 5-6M16 20c0-3-2-5-5-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <h1><?= $v->e($repo->title()) ?></h1>
        <?php if ($throttled): ?>
            <p class="alert" role="alert">Příliš mnoho neplatných odkazů. Zkuste to prosím později.</p>
        <?php else: ?>
            <p class="alert" role="alert">Tento odkaz už neplatí: vypršel, byl zrušen, nebo je neúplný.</p>
            <p class="muted">Požádejte toho, kdo vám ho poslal, o nový.</p>
        <?php endif ?>
        <p><a class="btn" href="<?= $v->e($login) ?>">Jsem z rodiny, přihlásit se</a></p>
    </section>
</div>
