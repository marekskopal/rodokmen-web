<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\News\NewsSummary $summary */
/** @var bool $unseen */
?>
<article class="card news-entry<?= $unseen ? ' news-unseen' : '' ?>" id="novinka-<?= $summary->entry->id ?>">
    <header class="news-head">
        <h2><time datetime="<?= $v->e(date('Y-m-d', $summary->entry->time)) ?>"><?= $v->e(date('j. n. Y', $summary->entry->time)) ?></time></h2>
        <?php if ($unseen): ?><span class="badge badge-new">nové</span><?php endif ?>
        <p class="news-phrases"><?= $v->e(implode(' · ', $summary->phrases())) ?></p>
    </header>
    <?php if ($summary->people !== []): ?>
        <h3>Noví předci</h3>
        <ul class="news-people">
            <?php foreach ($summary->people as $person): ?>
                <li><?= $v->personLink($person->slug) ?> <span class="muted"><?= $v->e($person->y) ?></span></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
    <?php if ($summary->documented !== []): ?>
        <h3>Nově doloženi zápisem z matriky</h3>
        <ul class="news-people">
            <?php foreach ($summary->documented as $person): ?>
                <li><?= $v->personLink($person->slug) ?> <span class="muted"><?= $v->e($person->y) ?></span></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
    <?php if ($summary->records !== []): ?>
        <h3>Nové zápisy</h3>
        <ul class="news-records">
            <?php foreach ($summary->records as $record): ?>
                <li>
                    <span class="kind kind-<?= $v->e($record->kind) ?>"><?= $v->e($v->kindLabel($record->kind)) ?></span>
                    <a href="/zapis/<?= $v->e(rawurlencode($record->key)) ?>"><?= $v->e($record->title) ?></a>
                    <span class="muted"><?= $v->e($record->date) ?></span>
                </li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
    <?php if ($summary->documents !== []): ?>
        <h3>Nové fotografie a dokumenty</h3>
        <ul class="news-records">
            <?php foreach ($summary->documents as $document): ?>
                <li><a href="/dokumenty#f-<?= $v->e(rawurlencode($document->img)) ?>"><?= $v->e($document->caption !== '' ? $document->caption : 'Fotografie') ?></a></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
    <?php if ($summary->stories !== [] || $summary->changedStories !== []): ?>
        <h3>Příběhy</h3>
        <ul class="news-records">
            <?php foreach ($summary->stories as $story): ?>
                <li><a href="<?= $v->e($story->url()) ?>"><?= $v->e($story->title) ?></a> <span class="muted">nový</span></li>
            <?php endforeach ?>
            <?php foreach ($summary->changedStories as $story): ?>
                <li><a href="<?= $v->e($story->url()) ?>"><?= $v->e($story->title) ?></a> <span class="muted">doplněný</span></li>
            <?php endforeach ?>
        </ul>
    <?php endif ?>
</article>
