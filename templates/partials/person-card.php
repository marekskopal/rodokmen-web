<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Data\Model\Person|null $p */
/** @var string|null $role */
/** @var bool|null $explore link to the explorer instead of the person page */
/** @var int|null $mark number of an ancestor met more than once among the ancestors shown (AncestorRepeats) */
/** @var bool|null $repeat whether this place repeats the ancestor, whose ancestors are shown at the first one */
$explore ??= true;
$size ??= '';
// A guest of a share link may open only the ancestors the link shares, and no person pages.
$guest = $v->guest();
$href = $p === null ? null : match (true) {
    $guest === null => $explore ? $v->explorerUrl($p->slug) : $v->personUrl($p->slug),
    $explore && $guest->allowsPerson($p->slug) => $v->explorerUrl($p->slug),
    default => null,
};
if ($p === null): ?>
    <div class="pcard pcard-empty <?= $v->e($size) ?>">
        <?php if (!empty($role)): ?><span class="pcard-role"><?= $v->e($role) ?></span><?php endif ?>
        <span class="pcard-name">neznámý</span>
    </div>
<?php else: ?>
    <<?= $href !== null ? 'a' : 'div' ?> class="pcard <?= $v->e($size) ?> st-<?= $p->st->value ?>"
       <?php if ($href !== null): ?>href="<?= $v->e($href) ?>"<?php endif ?>
       style="--c: <?= $v->e($repo->lineColor($p->line)) ?>">
        <?php if (!empty($role)): ?><span class="pcard-role"><?= $v->e($role) ?></span><?php endif ?>
        <span class="pcard-name"><?= $v->e($p->name) ?></span>
        <span class="pcard-years"><?= $v->statusMark($p->st) ?><?= $v->e($v->years($p)) ?></span>
        <?php if (isset($mark)): ?>
            <span class="rep-mark" title="<?= $v->e('Mezi předky vícekrát' . (!empty($repeat) ? ' – jejich předci jsou u prvního výskytu' : '')) ?>"><?= $mark ?></span>
        <?php endif ?>
    </<?= $href !== null ? 'a' : 'div' ?>>
<?php endif;
