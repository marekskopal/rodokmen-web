<?php
/** @var Rodokmen\Site\View\View $v */
/** @var list<Rodokmen\Site\News\NewsSummary> $summaries */
/** @var int $seen */
?>
<header class="page-head">
    <p class="eyebrow">Postup hledání</p>
    <h1>Novinky</h1>
    <p class="lead">Co nového jsme v matrikách zjistili – noví předci, zápisy, fotografie a příběhy, od posledních po nejstarší.</p>
</header>
<?php if ($summaries === []): ?>
    <p class="muted">Zatím tu nic není. Novinky se objeví po příštím nahrání dat z rodokmenu.</p>
<?php else: ?>
    <div class="news-list">
        <?php foreach ($summaries as $summary): $unseen = $summary->entry->id > $seen; require __DIR__ . '/partials/news-entry.php'; endforeach ?>
    </div>
<?php endif ?>
