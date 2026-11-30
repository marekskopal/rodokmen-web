<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Share\ShareForm $form */
/** @var list<Rodokmen\Site\Data\Model\Story> $stories */
/** @var list<Rodokmen\Site\Data\Model\Person> $people */
/** @var bool $configured */
use Rodokmen\Site\Share\ShareForm;

$error = static fn (string $field): string => isset($form->errors[$field])
    ? '<span class="field-error" id="share-' . $field . '-error" role="alert">' . $v->e($form->errors[$field]) . '</span>'
    : '';
// The hint and the error of a field, read out with it.
$described = static fn (string $field, bool $hint = false): string => ($hint || isset($form->errors[$field]))
    ? ' aria-describedby="' . trim(($hint ? 'share-' . $field . '-hint' : '') . (isset($form->errors[$field]) ? ' share-' . $field . '-error' : '')) . '"'
    : '';
?>
<header class="page-head">
    <p class="eyebrow"><a href="/sdileni">Sdílené odkazy</a></p>
    <h1>Nový odkaz ke sdílení</h1>
    <p class="lead">Kdo odkaz dostane, uvidí jen to, co tu vyberete – bez hesla a nic dalšího z rodokmenu.</p>
</header>

<?php if (!$configured): ?>
    <p class="alert">Odkazy nejde vytvořit: SITE_SECRET v .env musí mít aspoň 32 znaků.</p>
<?php endif ?>

<form class="filters share-form" method="post" action="/sdileni" novalidate>
    <div class="field">
        <label class="field-label" for="share-popis">Pro koho</label>
        <input id="share-popis" class="filter-text" type="text" name="popis" maxlength="80" placeholder="Např. teta Jana" value="<?= $v->e($form->label) ?>"<?= $described('popis', true) ?>>
        <span class="field-hint" id="share-popis-hint">Uvidí to i host: „Sdílený pohled pro …“.</span>
        <?= $error('popis') ?>
    </div>

    <div class="field">
        <label class="field-label" for="share-pribeh">Příběh</label>
        <select id="share-pribeh" name="pribeh"<?= $described('pribeh') ?>>
            <option value="">žádný</option>
            <?php foreach ($stories as $story): $value = ShareForm::storyValue($story->line?->slug, $story->main); ?>
                <option value="<?= $v->e($value) ?>" <?= $form->story === $value ? 'selected' : '' ?>><?= $v->e($story->title) ?></option>
            <?php endforeach ?>
            <?php if (count($stories) > 1): ?>
                <option value="<?= ShareForm::allStoriesValue() ?>" <?= $form->story === ShareForm::allStoriesValue() ? 'selected' : '' ?>>všechny příběhy</option>
            <?php endif ?>
        </select>
        <?= $error('pribeh') ?>
    </div>

    <div class="field">
        <label class="field-label" for="share-predci">Předci osoby</label>
        <select id="share-predci" name="predci"<?= $described('predci', true) ?>>
            <option value="">nesdílet předky</option>
            <?php foreach ($people as $person): ?>
                <option value="<?= $v->e($person->slug) ?>" <?= $form->root === $person->slug ? 'selected' : '' ?>><?= $v->e($person->name . ($person->y !== '' ? ' (' . $person->y . ')' : '')) ?></option>
            <?php endforeach ?>
        </select>
        <span class="field-hint" id="share-predci-hint">Host uvidí tuto osobu a její předky, nikdy její potomky. Osoby v příběhu půjdou otevřít, jen když patří mezi ně.</span>
        <?= $error('predci') ?>
    </div>

    <div class="field">
        <label class="field-label" for="share-hloubka">Kolik generací předků</label>
        <select id="share-hloubka" name="hloubka"<?= $described('hloubka') ?>>
            <option value="">všechny</option>
            <?php for ($depth = 1; $depth <= ShareForm::MaxDepth; $depth++): ?>
                <option value="<?= $depth ?>" <?= $form->depth === (string) $depth ? 'selected' : '' ?>><?= $v->e($v->plural($depth, 'generace', 'generace', 'generací')) ?></option>
            <?php endfor ?>
        </select>
        <?= $error('hloubka') ?>
    </div>

    <div class="field">
        <label class="filter-check">
            <input type="checkbox" name="skryt" value="1" <?= $form->hideLiving ? 'checked' : '' ?> aria-describedby="share-skryt-hint">
            Skrýt údaje osob, které možná žijí
        </label>
        <span class="field-hint" id="share-skryt-hint">Zůstane jen jméno. Za možná žijící se počítá, kdo nemá známé úmrtí a narodil se před méně než 100 lety. Text příběhu se neupravuje.</span>
    </div>

    <div class="field">
        <label class="field-label" for="share-platnost">Platnost</label>
        <select id="share-platnost" name="platnost"<?= $described('platnost') ?>>
            <?php foreach (ShareForm::Validities as $value => $label): ?>
                <option value="<?= $v->e($value) ?>" <?= $form->validity === (string) $value ? 'selected' : '' ?>><?= $v->e($label) ?></option>
            <?php endforeach ?>
        </select>
        <label class="field-hint" for="share-datum">Datum (při volbě „do data…“)</label>
        <input id="share-datum" class="filter-text" type="date" name="datum" value="<?= $v->e($form->date) ?>">
        <?= $error('platnost') ?>
    </div>

    <p><button type="submit" class="btn btn-primary" <?= $configured ? '' : 'disabled' ?>>Vytvořit odkaz</button></p>
</form>
