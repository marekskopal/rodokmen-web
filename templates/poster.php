<?php
/** @var Rodokmen\Site\View\View $v */
/** @var Rodokmen\Site\Data\Repository $repo */
/** @var Rodokmen\Site\Data\Model\Person $person */
/** @var Rodokmen\Site\View\Poster\PosterOptions $options */
/** @var string $heading */
/** @var list<Rodokmen\Site\Data\Model\Person> $descendants */
/** @var int $available */
/** @var int $readable */
/** @var bool $auto */
/** @var Rodokmen\Site\View\Poster\PosterSheet $sheet */
/** @var Rodokmen\Site\View\Poster\Pdf\PdfTools $pdfTools */
/** @var list<Rodokmen\Site\View\Poster\Pdf\PdfColor> $pdfColors */
use Rodokmen\Site\View\Poster\Orientation;
use Rodokmen\Site\View\Poster\Pdf\PdfColor;
use Rodokmen\Site\View\Poster\PaperFormat;
use Rodokmen\Site\View\Poster\Poster;
use Rodokmen\Site\View\Poster\PosterLayout;
use Rodokmen\Site\View\Poster\PosterOptions;
use Rodokmen\Site\View\Poster\PosterParts;
use Rodokmen\Site\View\Poster\PosterStyle;
use Rodokmen\Site\View\Poster\PosterTrim;

$points = $sheet->smallestPoints();
$posterUrl = '/predci/' . rawurlencode($person->slug) . '/plakat';
$fileQuery = $options->query(!$auto);
parse_str($fileQuery, $fileFields);
// CMYK is the default for a print shop; RGB when the server cannot convert the colours.
$defaultColor = $pdfTools->canCmyk() ? PdfColor::Cmyk : PdfColor::Rgb;
// Where the heading or the footer goes (or nowhere), with the switches of its parts, which count only with it. The
// places depend on the layout and on each other (PosterParts::places()): both come again with every choice (data-live).
$partSwitches = static function (string $main, string $label, array $parts) use ($v, $options): string {
    $box = static fn (string $name, string $text): string => sprintf(
        '<label class="filter-check"><input type="checkbox" name="%s" value="1"%s> %s</label>',
        $name,
        $options->parts->ticked($name) ? ' checked' : '',
        $v->e($text),
    );
    $place = '';
    $heading = $main === PosterParts::Places[0];
    foreach ($options->parts->places($main, $options->layout) as $placement) {
        $place .= sprintf(
            '<option value="%s"%s>%s</option>',
            $placement->value,
            $placement === $options->parts->place($main) ? ' selected' : '',
            $v->e($heading ? $placement->headingLabel() : $placement->label()),
        );
    }

    return '<div class="poster-parts" role="group" aria-label="' . $v->e($label) . '" data-live="' . $v->e($main) . '">'
        . '<label class="poster-place">zobrazit <select name="' . $main . '">' . $place . '</select></label>'
        . '<span class="poster-parts-sub">' . implode('', array_map($box, array_keys($parts), $parts)) . '</span></div>';
};
?>
<header class="page-head poster-head">
    <p class="eyebrow"><a href="<?= $v->e($v->explorerUrl($person->slug)) ?>">Prohlížeč předků</a></p>
    <h1>Plakát předků <span class="muted thin"><?= $v->e($person->name) ?></span></h1>
    <p class="lead">Předci na jednom velkém listu papíru – k vytištění, nebo k uložení jako PDF pro tiskárnu.</p>
</header>

<form class="filters poster-toolbar" method="get" data-live-form>
    <div class="poster-fields">
        <label class="field"><span class="field-label">Rozvržení</span>
            <select name="rozvrzeni">
                <?php foreach (PosterLayout::cases() as $layout): ?>
                    <option value="<?= $layout->value ?>" <?= $layout === $options->layout ? 'selected' : '' ?>><?= $v->e($layout->label()) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="field"><span class="field-label">Papír</span>
            <select name="format">
                <?php foreach (PaperFormat::cases() as $format): ?>
                    <option value="<?= $format->value ?>" <?= $format === $options->format ? 'selected' : '' ?>><?= $v->e($format->label()) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="field"><span class="field-label">Orientace</span>
            <select name="orientace">
                <?php foreach (Orientation::cases() as $orientation): ?>
                    <option value="<?= $orientation->value ?>" <?= $orientation === $options->orientation ? 'selected' : '' ?>><?= $v->e($orientation->label()) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="field"><span class="field-label">Generací</span>
            <select name="generace" data-live="depth">
                <option value="" <?= $auto ? 'selected' : '' ?>>doporučeno (<?= $readable ?>)</option>
                <?php for ($i = 1; $i <= max(1, $available); $i++): ?>
                    <option value="<?= $i ?>" <?= !$auto && $i === $options->depth ? 'selected' : '' ?>><?= $i ?></option>
                <?php endfor ?>
            </select>
        </label>
        <?php if (count(PosterStyle::cases()) > 1): ?>
            <label class="field"><span class="field-label">Styl</span>
                <select name="styl">
                    <?php foreach (PosterStyle::cases() as $style): ?>
                        <option value="<?= $style->value ?>" <?= $style === $options->style ? 'selected' : '' ?>><?= $v->e($style->label()) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>
        <?php if ($descendants !== []): ?>
            <?php // Only the painted tree draws them; the field comes back with it (data-live). ?>
            <label class="field" data-live="descendants"<?= $options->layout === PosterLayout::PaintedTree ? '' : ' hidden' ?>><span class="field-label">Potomci</span>
                <select name="potomci">
                    <option value="">vypnuto</option>
                    <?php foreach ($descendants as $descendant): ?>
                        <option value="<?= $v->e($descendant->slug) ?>" <?= $descendant->slug === $options->descendant ? 'selected' : '' ?>>až po <?= $v->e($descendant->name) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        <?php endif ?>
        <label class="filter-check poster-blanks">
            <input type="checkbox" name="dopsat" value="1" <?= $options->blanks ? 'checked' : '' ?>>
            Neznámé roky jako místo k dopsání
        </label>
        <label class="filter-check poster-uncertain">
            <input type="checkbox" name="bez-otazniku" value="1" <?= $options->hideUncertain ? 'checked' : '' ?>>
            Jména bez otazníků „(?)“
        </label>
        <div class="poster-title-field">
            <label class="field"><span class="field-label">Nadpis</span>
                <input type="text" class="filter-text" name="nadpis" value="<?= $v->e($options->title) ?>" maxlength="<?= PosterOptions::MaxTitleLength ?>" placeholder="<?= $v->e($heading) ?>">
            </label>
            <?= $partSwitches('nadpis-zobrazit', 'Části nadpisu', ['nadpis-osoba' => 'výchozí osoba', 'nadpis-generace' => 'počet generací']) ?>
        </div>
        <input type="hidden" name="<?= PosterParts::Marker ?>" value="1">
        <fieldset class="poster-footer-field">
            <legend class="field-label">Patička</legend>
            <?= $partSwitches('paticka-zobrazit', 'Části patičky', ['paticka-nazev' => 'název rodokmenu', 'paticka-datum' => 'datum', 'paticka-legenda' => 'legenda']) ?>
        </fieldset>
    </div>
    <div class="poster-actions">
        <p class="poster-summary" data-live="summary" aria-live="polite">
            <?= $v->e($options->format->label() . ' ' . $options->orientation->label()) ?>
            (<?= $options->width() ?> × <?= $options->height() ?> mm), nejmenší písmo jmen <?= $v->e(number_format($points, 1, ',', '')) ?> pt.
            <?php if ($points < Poster::ReadablePoints): ?>
                <strong class="poster-warn">Takové písmo bude špatně čitelné – zvolte větší papír nebo méně generací.</strong>
            <?php endif ?>
        </p>
        <button type="submit" class="btn" data-live-submit>Zobrazit</button>
        <a class="btn" data-live="svg" href="<?= $v->e($posterUrl . '.svg?' . $fileQuery) ?>" download>Stáhnout SVG</a>
        <button type="button" class="btn" data-print>Tisk</button>
        <?php if ($pdfTools->canRender()): ?>
            <details class="poster-pdf" data-pdf-menu>
                <summary class="btn btn-primary">PDF <span aria-hidden="true">▾</span></summary>
                <div class="poster-pdf-menu">
                    <fieldset class="poster-pdf-group">
                        <legend class="field-label">Barvy</legend>
                        <?php foreach ($pdfColors as $color): ?>
                            <?php $disabled = $color === PdfColor::Cmyk && !$pdfTools->canCmyk() ?>
                            <label class="filter-check"><input type="radio" name="barvy" value="<?= $color->value ?>" form="poster-pdf"<?= $color === $defaultColor ? ' checked' : '' ?><?= $disabled ? ' disabled' : '' ?>> <?= $v->e($color->label()) ?></label>
                        <?php endforeach ?>
                        <?php if (!$pdfTools->canCmyk()): ?>
                            <p class="muted poster-pdf-note">Server neumí převod do CMYK (chybí mu Ghostscript nebo profil barev).</p>
                        <?php endif ?>
                    </fieldset>
                    <fieldset class="poster-pdf-group">
                        <legend class="field-label">Pro tiskárnu</legend>
                        <label class="filter-check"><input type="checkbox" name="spadavka" value="1" form="poster-pdf"<?= $pdfTools->canTrim() ? '' : ' disabled' ?>> Spadávka <?= (int) PosterTrim::Bleed ?> mm</label>
                        <label class="filter-check"><input type="checkbox" name="znacky" value="1" form="poster-pdf"<?= $pdfTools->canTrim() ? '' : ' disabled' ?>> Ořezové značky</label>
                    </fieldset>
                    <p class="poster-pdf-size" data-pdf-size aria-live="polite">Plakát <?= $options->width() ?> × <?= $options->height() ?> mm (1:1)</p>
                    <button type="submit" class="btn btn-primary" form="poster-pdf" data-pdf-submit>Stáhnout PDF</button>
                    <p class="poster-pdf-status" role="status" data-pdf-status></p>
                </div>
            </details>
        <?php endif ?>
    </div>
</form>

<?php if ($pdfTools->canRender()): ?>
    <?php // The PDF's own form: the poster's choices as they are shown, the menu's fields join it (form="poster-pdf"). ?>
    <form id="poster-pdf" class="poster-pdf-form" method="get" action="<?= $v->e($posterUrl . '.pdf') ?>" data-pdf-form data-live="pdf" data-width="<?= $options->width() ?>" data-height="<?= $options->height() ?>" data-bleed="<?= (int) PosterTrim::Bleed ?>" data-slug="<?= (int) PosterTrim::Slug ?>">
        <?php foreach ($fileFields as $name => $value): ?>
            <input type="hidden" name="<?= $v->e((string) $name) ?>" value="<?= $v->e(is_string($value) ? $value : '') ?>">
        <?php endforeach ?>
    </form>
<?php endif ?>

<p class="muted poster-hint">
    <strong>Tisk</strong> otevře dialog tisku – velikost papíru se nastaví sama a okraje nejsou potřeba (nejspolehlivěji v Chrome, Edge a Firefoxu).
    <?php if ($pdfTools->canRender()): ?>
        <strong>PDF</strong> je pro tiskárnu: v měřítku 1:1, vektorové (ostré v jakémkoli rozlišení, tedy i ve 300 DPI) a s písmy uvnitř<?= $pdfTools->canCmyk() ? ', v barvách CMYK pro ofsetový tisk (FOGRA39, PDF/X-4); spadávku a ořezové značky přidejte, když o ně tiskárna žádá' : '' ?>.
    <?php endif ?>
    SVG je pro další úpravy; písmo historického stylu (EB Garamond) má v sobě.
</p>

<div class="poster-preview" data-live="preview" data-live-busy>
    <div class="poster-sheet <?= $v->e($options->pageName()) ?>" style="--w: <?= $options->width() ?>mm; --h: <?= $options->height() ?>mm; --ratio: <?= round($options->width() / $options->height(), 4) ?>">
        <?= $sheet->svg ?>
    </div>
</div>
