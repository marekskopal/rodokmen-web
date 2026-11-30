<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Data\Model\Story $story */
/** @var string $html */
/** @var bool $more other stories exist (that the guest may read) */
$guest = $v->guest();
?>
<header class="page-head">
    <?php if ($story->line !== null): ?>
        <?php if ($guest !== null): ?>
            <p class="eyebrow"><?= $v->lineDot($story->line->k) ?>Rod <?= $v->e($story->line->name) ?></p>
        <?php else: ?>
            <p class="eyebrow"><a href="/rod/<?= $v->e(rawurlencode($story->line->slug)) ?>"><?= $v->lineDot($story->line->k) ?>Rod <?= $v->e($story->line->name) ?></a></p>
        <?php endif ?>
    <?php endif ?>
    <h1><?= $v->e($story->title) ?></h1>
    <?php if ($story->lead !== ''): ?><p class="lead"><?= $v->e($story->lead) ?></p><?php endif ?>
</header>
<div class="prose" data-anchor-headings>
    <?= $html ?>
</div>
<?php if ($guest === null): ?>
    <p class="share-this">
        <a class="btn" href="/sdileni/novy?pribeh=<?= $v->e(rawurlencode(Rodokmen\Site\Share\ShareForm::storyValue($story->line?->slug, $story->main))) ?>">Sdílet příběh odkazem</a>
    </p>
    <p class="next-step">
        <?php if ($more): ?><a href="/pribehy">Příběhy dalších rodů →</a> · <?php endif ?>
        <a href="/zajimavosti">Zajímavosti z rodokmenu →</a>
    </p>
<?php elseif ($more || $guest->root() !== null): ?>
    <p class="next-step">
        <?php if ($more): ?><a href="/pribehy">Příběhy dalších rodů →</a><?php endif ?>
        <?php if ($more && $guest->root() !== null): ?> · <?php endif ?>
        <?php if ($guest->root() !== null): ?><a href="<?= $v->e($v->explorerUrl($guest->root()->slug)) ?>">Předci – <?= $v->e($guest->root()->name) ?> →</a><?php endif ?>
    </p>
<?php endif ?>
