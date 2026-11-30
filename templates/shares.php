<?php
/** @var Rodokmen\Site\View\View $v */
/** @var list<Rodokmen\Site\Share\ShareListItem> $items */
/** @var string|null $new id of the link just created */
/** @var bool $configured */
/** @var int $now */
use Rodokmen\Site\Share\ShareForm;
use Rodokmen\Site\Share\ShareStore;

$date = static fn (int $time): string => date('j. n. Y', $time);
?>
<header class="page-head">
    <p class="eyebrow">Rodokmen</p>
    <h1>Sdílené odkazy</h1>
    <p class="lead">
        Odkaz otevře příběh nebo předky jedné osoby i lidem bez hesla – nic dalšího z rodokmenu neuvidí.
        Kdo odkaz má, může ho poslat dál; zrušený nebo prošlý odkaz přestane fungovat hned.
    </p>
    <p><a class="btn btn-primary" href="/sdileni/novy">Nový odkaz</a></p>
</header>

<?php if (!$configured): ?>
    <p class="alert">Odkazy nejde vytvořit: SITE_SECRET v .env musí mít aspoň 32 znaků.</p>
<?php endif ?>

<?php if ($items === []): ?>
    <p class="empty-note">Zatím žádné odkazy. Sdílet můžete příběh i předky – tlačítkem „Sdílet“ na jejich stránce.</p>
<?php else: ?>
    <ul class="share-list">
        <?php foreach ($items as $item): $share = $item->share; ?>
            <li id="odkaz-<?= $v->e($share->id) ?>" class="share-item <?= $item->active ? '' : 'share-ended' ?> <?= $share->id === $new ? 'share-new' : '' ?>">
                <div class="share-head">
                    <strong><?= $v->e($share->label !== '' ? $share->label : 'Odkaz bez popisu') ?></strong>
                    <span class="muted">
                        <?php if ($share->revoked !== null): ?>
                            zrušen <?= $v->e($date($share->revoked)) ?>
                        <?php elseif (!$item->active): ?>
                            vypršel <?= $v->e($date((int) $share->expires)) ?>
                        <?php elseif ($share->expires !== null): ?>
                            platí do <?= $v->e($date($share->expires)) ?>
                        <?php else: ?>
                            platí bez omezení
                        <?php endif ?>
                        · otevřen <?= (int) $share->uses ?>× <?= $share->lastUsed !== null ? '(naposledy ' . $v->e($date($share->lastUsed)) . ')' : '' ?>
                    </span>
                </div>
                <p class="share-contents"><?= $v->e($item->contents) ?></p>
                <?php /* An expired link can still be extended: it works again for whoever has it. */ ?>
                <?php if ($share->revoked === null && $item->url !== ''): ?>
                    <?php if ($item->active): ?>
                    <div class="share-link">
                        <label class="sr-only" for="url-<?= $v->e($share->id) ?>">Odkaz</label>
                        <input id="url-<?= $v->e($share->id) ?>" class="filter-text" type="text" readonly value="<?= $v->e($item->url) ?>" data-copy-source>
                        <button type="button" class="btn btn-primary" data-copy="#url-<?= $v->e($share->id) ?>">Kopírovat</button>
                    </div>
                    <?php endif ?>
                    <div class="share-actions">
                        <form method="post" action="/sdileni/<?= $v->e($share->id) ?>/prodlouzit" class="share-extend">
                            <label>Platnost od dneška
                                <select name="platnost">
                                    <?php foreach (ShareForm::Validities as $value => $label): if ($value === 'datum') continue; ?>
                                        <option value="<?= $v->e($value) ?>" <?= (string) $value === ShareForm::DefaultValidity ? 'selected' : '' ?>><?= $v->e($label) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                            <button type="submit" class="btn">Změnit platnost</button>
                        </form>
                        <form method="post" action="/sdileni/<?= $v->e($share->id) ?>/zrusit">
                            <button type="submit" class="btn btn-ghost">Zrušit odkaz</button>
                        </form>
                    </div>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
    <p class="muted">Zrušené a prošlé odkazy zmizí z přehledu po <?= ShareStore::RetentionDays ?> dnech.</p>
<?php endif ?>
