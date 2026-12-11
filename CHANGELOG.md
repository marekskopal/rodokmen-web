# Changelog

All notable changes of rodokmen-web. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions follow [Semantic Versioning](https://semver.org/).

**Versions.** The website (the Docker image `ghcr.io/marekskopal/rodokmen-web` and the git tags `vX.Y.Z`) has
the version in the headings below. The sync client `bin/rodokmen-sync` has a version of its own
(`rodokmen-sync --version`), attached to every GitHub release. Both talk through the data bundle, whose format
number changes only when old clients or servers could not read it – see *Bundle format* in each release.

## [Unreleased]

## [1.9.0] - 2026-12-11

Anniversaries of the ancestors on the home page, ancestors met more than once marked as such, and the poster
heading also bottom left.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.3.0 keeps
working.

### Website

- **Anniversaries on the home page:** round anniversaries (50, 100, 150 … years) of the ancestors' births, baptisms,
  marriages and deaths in the current month – or in the nearest later month that has some – sorted by the day, with
  links to the persons and the register entries ("před 100 lety zemřel …"). The dates come from the facts and the
  register entries; an entry with the day refines a fact that has only the year. Events known only by the year are
  listed below as the anniversaries of the year; approximate dates ("asi 1720") have none.
- **Ancestors met more than once** (pedigree collapse, `SAME` in the skill's data): the poster, the fan chart, the
  full tree and the explorer show such an ancestor at every place with the same number in a circle, explained in
  their legend, and draw their ancestors only once, at the first place – instead of the same branch twice with
  nothing to tell it was the same people. Pointing at one place of the ancestor in the fan outlines the others; the
  person page says through whom they are an ancestor more than once.
- **Poster heading bottom left:** the heading of the poster can now also go to the bottom left corner (*vlevo dole*;
  the old places are now called *vlevo nahoře* and *vpravo nahoře*), on the fan, the tree and the painted tree; the
  footer then goes to the right. The half fan and the tree from left to right have no free corner there and keep
  the heading at the top.
- **Painted tree without an empty side:** when one parent's ancestors are known much further back than the other's,
  the tree no longer leaves room empty beside the shorter side – each side now reaches its own edge of the sheet.
- **Fan poster:** the heading in a corner beside the 360° fan keeps clear of its outermost generation.

- **Dependencies:** PHP libraries and the front-end tools within their versions (PHPUnit 13.5, Playwright 1.66,
  Vitest 5.1, pnpm 12.29), the EB Garamond font 5.3.1.

### Bundle format

- Unchanged: format 1.

## [1.8.1] - 2026-12-10

A fix of the person cards' colours broken in 1.8.0.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.3.0 keeps
working.

### Website

- **Person cards in their own colours again:** since 1.8.0 the colours of the statistics charts also painted the
  cards of the ancestors and of the family tree in the colour of how each person is documented.

### Bundle format

- Unchanged: format 1.

## [1.8.0] - 2026-12-10

Statistics of the family, and posters that read better where years are missing or names uncertain.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.3.0 keeps
working.

### Website

- **Statistics of the family** (`/statistiky`, in the menu and linked from the totals on the home page): how
  complete the research is in every generation – how many of the 2ⁿ ancestors are known, split by how they are
  documented –, age at death by the century of birth, age at the first marriage of men and women, the number of
  known children per family, the most common given names by century and the trades found in the facts.
- **Poster with room for the missing years:** a note after a name split over two lines ("(?)") stays on the line
  of the surname instead of going next to the empty room for a year, where it read as the year to write in.
- **Poster without question marks:** a new checkbox *Jména bez otazníků „(?)“* leaves the marks of an uncertain
  reading out of the names on the poster; off by default.

### Bundle format

- Unchanged: format 1.

## [1.7.0] - 2026-12-08

The ancestor poster as a PDF for a print shop: CMYK, 1:1, with the bleed and crop marks.

**Upgrading.** Docker: `docker compose pull && docker compose up -d` – the image brings everything for the PDF.
Apache: `composer install --no-dev` and `pnpm install --frozen-lockfile --prod && pnpm build` as after every update;
for the PDF install `rsvg-convert`, Ghostscript (≥ 10.05 for PDF/X-4), EB Garamond as TrueType and the CMYK profile
in `SITE_PDF_ICC` – see *Apache without Docker* in the README. Without them the poster only prints from the browser
as before. Installed `rodokmen-sync` 1.3.0 keeps working.

### Website

- **Poster: PDF for a print shop.** The poster's "Tisk / PDF" button is now two: **Tisk** prints from the browser as
  before, and **PDF** opens a menu for a PDF made on the server – what print shops ask for: 1:1 to the paper, vector
  (sharp at any resolution, so also at 300 DPI) with the fonts inside.
  - **Barvy:** CMYK for a print shop (the default) – ISO Coated v2 (ECI) for FOGRA39, offset on coated paper, as
    PDF/X-4 with the output intent; black and grey stay on the black plate alone, so that small letters stay sharp
    – or RGB for the screen and home printers.
  - **Spadávka 3 mm** draws the paper 3 mm past the edges, and **Ořezové značky** adds crop marks around the sheet;
    the menu shows the size of the page. The choices are remembered in the browser.
  - The Docker image brings `rsvg-convert`, Ghostscript, EB Garamond as TrueType and the profile (downloaded from
    eci.org at build time and checked by its SHA-256). Elsewhere, see *Apache without Docker* in the README; what is
    missing the menu leaves out (`SITE_PDF_RSVG`, `SITE_PDF_GHOSTSCRIPT`, `SITE_PDF_ICC`).

### Bundle format

- Unchanged: format 1.

## [1.6.0] - 2026-12-01

News of every upload, a map that moves through time, posters with room for the missing years, and a faster search.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.3.0 keeps
working. The news history is stored in `var/news` (`SITE_NEWS_DIR`): back it up with the rest of `var/`.

### Website

- **News.** A new page `/novinky` (linked in the footer) lists what each upload of the data added: new ancestors,
  ancestors newly documented by a register entry, new register entries, family photos and documents, and new or
  extended stories, newest first. The home page shows the latest of them under "Nově zjištěno", marked "nové" until
  the visitor has opened `/novinky`.
  - The website notices new data itself when the news are shown, whether they came over the sync API, by rsync or
    as a copy, and compares them with the data it saw before. A rollback removes the news of the upload it undoes.
  - The history is stored in `var/news` (`SITE_NEWS_DIR`): back it up with the rest of `var/`. The first data after
    the update are only remembered, so the news start with the next upload.
  - Guests of share links do not see the news.
  - `php bin/demo-data.php <folder> <news folder>` also writes a news history for the demo family (`make demo`).
- **Map in time.** `/mapa` has a time slider: "Století" or "Desetiletí" and a year show only the places, and the
  persons in them, with a birth, a marriage, a death or another dated fact there in that period; "Vše" shows all of
  them as before. The years come from the facts that name the place, otherwise from the year of birth.
- **Moves of the family.** "Ukázat migrace" on the map draws an arrow from the birthplace of a parent to the
  birthplace of the child, in the colour of the child's line, with the children's names on hover; the time slider
  filters them too.
- **Poster: room for the missing years.** A new choice, "Neznámé roky jako místo k dopsání", writes an unknown year
  as a blank as wide as four digits ("1774–____") instead of "?", to fill in by hand on the printed poster; in every
  layout, the preview, printing and the SVG. A hyphen between spaces ("1774 - ?") now counts as the dash, in the
  website's fan chart too.
- **Faster search.** The search index is built once per upload of the data and cached in `var/cache/search`; a
  browser that has the current index gets `304 Not Modified`. Images and the index now also answer `304` behind a
  proxy that compresses responses (weak `ETag`s from nginx gzip).
- **Fixes.** A lifespan with only a death ("? – 1801") no longer counts as the year of birth (living persons
  on share links, GEDCOM). An unknown evidence state or kind of register entry from a newer exporter is read as
  unknown evidence or another kind of entry instead of breaking the website.

### Bundle format

- Unchanged: format 1.

## [1.5.0] - 2026-11-30

Share links: a story, a person's ancestors or both, for relatives who do not have the family password.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.3.0 keeps
working. The links are stored in `var/shares` (`SITE_SHARE_DIR`): back it up with the rest of `var/`. A new
`SITE_SECRET` invalidates every link; a new password does not.

### Website

- **Share links.** "Sdílet" on a story or in the ancestor explorer opens a form, prefilled with the story or the
  person, for a link that works without the password. It sets:
  - for whom (the guest sees it);
  - the story: one, all or none;
  - whose ancestors, and how many generations;
  - hiding the details of persons who may be living (on by default): no known death and born less than 100 years
    ago, the year estimated from the descendants when unknown;
  - the validity: 1, 7 or 30 days, a year, unlimited or until a date.
- **What the guest sees.** Only the pages of the link, under a banner saying for whom it is and until when, with a
  menu of just the stories and the ancestors and no search.
  - Persons in a shared story lead to their ancestors only when the link shares those too; otherwise only their
    names remain. Links to register entries, lines and families keep only their text.
  - The ancestor explorer stays within the depth of the link and never shows the shared person's descendants.
  - Any other page says it is not shared and leads back. An ended link says so and offers the family the login,
    which returns to the page.
- **Managing the links.** `/sdileni` (linked in the footer) lists every link: for whom, what it opens, until when,
  and how often and when it was last opened.
  - A working link can be copied.
  - Any link that is not revoked can be extended, even after it expired, or revoked; the change applies at once.
- **Security.**
  - Only visitors logged in with the password manage the links, and changes are refused from other sites.
  - A link is its id signed with `SITE_SECRET`; the file of the links alone does not reveal them.
  - Wrong links are throttled per address like the login.

### Bundle format

- Unchanged: format 1.

## [1.4.1] - 2026-11-23

The painted tree poster can show the descendants down to the home person, the fan's legend explains its colours,
and the sync API tells what went wrong on the server.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.3.0 keeps
working.

### Website

- **Fan chart: a legend that matches the chart.** It listed a colour found nowhere in the fan and took paler
  segments for probable ancestors, while paleness also marks older generations. It now names the family lines
  drawn in the fan with their colours (and the colours of the father's and mother's side for ancestors outside
  them), and only the keys that occur. Probable ancestors and those only from someone else's tree are hatched
  instead of paler: the colour tells the line, the paleness the generation, the stripes the uncertainty.
- **Painted tree poster: the descendants down to the home person.** For an ancestor of the website's default
  person, a new "Potomci" select (off by default) adds their descendants down to the chosen one – the child, the
  grandchild, … up to the default person – on smaller ribbons in the person's colour on the trunk below them.
  The trunk grows longer for them, the mound and the roots stay in view. Only the painted tree draws them; with
  the other layouts the select is hidden. The download keeps the choice.
- **Sync API: a server fault says what is wrong.** An upload, a commit or a rollback that fails on the server
  (e.g. a read-only or full disk) answers with JSON `{"error": "Server error: Cannot write …: Read-only file
  system"}`, which `rodokmen-sync` prints, instead of the website's HTML error page; failed file operations name
  the system's reason.
- **Logs reach the site's error log under FastCGI.** With mod_fcgid or PHP-FPM, the log lines meant for stderr
  (and the records the log folder could not take) go through PHP's SAPI logger to the site's Apache error log;
  the process's own stderr ended in the main error log of Apache, or nowhere.

### Bundle format

- Unchanged: format 1.

## [1.4.0] - 2026-11-22

Every family line can have its own story, each line has a page, the home page shows the stories beside a map of
the places, and the heading and the footer of the poster can go to either side.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Download `rodokmen-sync` 1.3.0 to
publish the stories of the other lines; the installed 1.2.0 keeps working, without them.

### Website

- **Stories for every family line.** Besides the main story, a story of each line (published by `rodokmen-sync`
  as `md/pribeh-<line>.md`) has its page `/pribeh/<line>`; `/pribeh` leads to the main story and `/pribehy` lists
  them all. One story is a menu item of its own, more of them are "Příběhy". Line cards and line pages link to
  their line's story, and the search finds the stories.

- **A page for every family line:** `/rod/<line>` with the line's description, its people by generation (the most
  distant first), its places, the button to its ancestors and its story. The home cards and the person pages link
  to it.

- **The story reads its front matter.** The skill's `title` and `lead` were shown as a rule and a heading; they are
  now the story's title and lead. `web.json → pribeh` (`menu`, `rod`, `tlacitko`) sets the menu item, the line and
  the button; without a story there is no page and no menu item.

- **Links in the skill's texts lead to this site's pages** (`/osoba/x/` → `/osoba/x`, `/zdroj/k/` → `/zapis/k`,
  `/rod/s/` → `/rod/s`, `/rody/` → `/`); a link to a family keeps only its text.

- **Home page: the stories beside a map.** The main story card with the other stories below it, and next to them
  a map of the places in their lines' colours, which opens a place on the full map. The story card shows the
  introduction from `web.json → uvod` (heading, paragraphs, photo with its caption). Small maps fit the Czech
  lands like the full map and get zoom buttons when a place lies outside.

- **Ancestor poster: the heading and the footer on either side.** Instead of the "zobrazit" checkbox, a select box
  puts the heading or the footer on the left or the right, or turns it off ("vypnuto"). The defaults are as before:
  the heading on the left, the footer on the right. Above the half fan a footer on the heading's side goes below
  it. Links with the old checkboxes keep working.

- **README:** the stories of the lines (`data/pribehy/`), and the painted tree poster with the heading on the right.

### rodokmen-sync

- **1.3.0: stories of the other lines.** Each `data/pribehy/<line>.md`, `<line>` being a line's address in
  `site.json`, is published as `md/pribeh-<line>.md` without its `<!-- … -->` notes; other files are skipped with
  a message. It warns about broken links to persons, records, lines and families, and about a story of the main
  story's line, which is not shown. A deleted file leaves the website on the next sync.

### Bundle format

- Unchanged: format 1 (the stories use paths it already allowed).

## [1.3.0] - 2026-11-20

The historical painted tree is the default poster, drawn like an illuminated manuscript, and the heading and the
footer of the poster can be left out.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.2.0 keeps
working.

### Website

- **Ancestor poster: the historical painted tree by default.** A poster opened without choices is the painted
  tree in the historical style (it was the fan in the simple style); A1 landscape and the readable number of
  generations as before.

- **Ancestor poster: heading and footer to choose.** Checkboxes under the heading's text leave out the heading, or
  the person or the number of generations in its subtitle; those on their own row leave out the footer, or its
  name, date or legend (the family lines and the note on uncertain ancestors). Everything is shown by default, and
  the parts of a hidden heading or footer keep their ticks, greyed out, for when it comes back. Without a heading
  the tree starts at the top margin. The download keeps the choice.

- **Ancestor poster: the footer says the poster's heading.** Beside the date it wrote the website's title, even
  when the heading was another person's family or the visitor's own.

- **Ancestor poster: trees rise beside the title.** A tree used to start below the band of the title, which left an
  empty strip across the top when it is shallow on the left – often the painted tree, whose lines grow higher on
  one side, or the tree from left to right. It now reaches as high as its names keep clear of the title; branches
  and leaves may grow behind it. The taller tree may fit one more readable generation.

- **Checkboxes look like the other fields:** a rounded square, filled with the accent colour and ticked when on
  (on the poster, the generations and the numbered list of ancestors).

- **README:** a screenshot of the historical painted tree.

- **Docker image** builds again after the `composer` base image dropped the mbstring extension: the PHP extensions
  the libraries need are checked in the image that runs the site.

- **Historical poster: an illuminated border.** The double rule with diamonds in the corners gave way to a border
  like the margin of a medieval manuscript: a vermilion band between ink and gold rules, a gold vine with leaves,
  tendrils, berries and flowers winding along it, and a gold quatrefoil on lapis in every corner. Drawn by an
  unsteady hand and the same every time for the same person; all vector, so it prints sharp up to A0. The margin
  of the historical style is a little wider (5 % of the short side instead of 3.5 %), so a crowded poster may
  fit one generation less on the same paper.

- **Historical poster: a title like the opening of a manuscript.** The heading lies on a parchment scroll rolled up
  at both ends instead of a rounded panel, its first letter is an illuminated initial (a gold letter on lapis in a
  gold square with white pen work) as tall as both lines, the subtitle is written in red, and the footer is dated
  "dne 20. 11. léta Páně MMXXVI". The simple style is unchanged.

- **Painted tree: a flowering meadow and pen-hatched wood.** The mound under the tree is strewn with little
  flowers in white, vermilion and lapis with golden hearts, tufts of grass and wild strawberries, like the
  millefleurs grounds of old illuminations, as dense on A0 as on A3. The trunk and the thick branches are shaded
  with short strokes of the pen along their shaded side, and their ink outline is a little stronger.

- **Historical poster: aged parchment.** The paper is no longer one even gradient: its corners are yellowed more
  than the middles of the sides, a few large faint stains with tide lines lie on it, and rusty spots of foxing
  gather towards the edges. Different for every person, the same every time, all vector, and the ink keeps its
  contrast (WCAG AA) on the darkest spot.

- **Painted tree: larger names in the ovals.** The names on the oval plaques are fitted to the oval itself rather
  than to a box inside it, and may take a line for the given names and one for the surname (a birth surname
  after "roz." stays with it, a note in brackets moves to the line of the years). On a crowded A1 the letters are
  almost twice as large. In the historical style the names are measured letter by letter in EB Garamond rather than
  by an average letter, so the usual names, narrower than the average, get larger letters still. When
  the number of generations is left to the poster, the room gained may go to one more generation instead. The
  flat ovals are a little taller (two thirds of their width), the lines of a split name closer together, and the
  text may reach a little further along an oval than across it, as its inner ring does – so the names on the flat
  ovals are about a sixth larger still. The ribbons are unchanged.

### rodokmen-sync

- Unchanged: 1.2.0.

### Bundle format

- Unchanged: format 1.

## [1.2.1] - 2026-11-19

The person page tells a life in order, and the dependencies are up to date.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update. Installed `rodokmen-sync` 1.2.0 keeps
working.

### Website

- **Person page: the life from birth to death.** The facts were listed in the order of the data, not of the life.
  They are now sorted by the date they mention: within a year births and baptisms come first and deaths and
  burials last; a birth without a date opens the list, a death without a date closes it, and an undated fact
  such as a trade stays after the fact it follows, but before the death.

- **Dependencies:** PHP libraries within their versions; the Docker image builds its front-end libraries with
  Node.js 26 LTS (was 24) and the current pnpm. The PHP 8.5 base image is unchanged.

### rodokmen-sync

- Unchanged: 1.2.0.

### Bundle format

- Unchanged: format 1.

## [1.2.0] - 2026-11-17

Ancestor poster: fans, trees and a painted tree on one sheet for printing, in a simple or a historical style.

**Upgrading.** Docker: `docker compose pull && docker compose up -d`. Apache: `composer install --no-dev` and
`pnpm install --frozen-lockfile --prod && pnpm build` as after every update – the build now also copies the EB
Garamond font of the historical style. Installed `rodokmen-sync` 1.2.0 keeps working.

### Website

- **Ancestor poster** (`/predci/{slug}/plakat`, "Plakát předků" in the explorer, the fan chart and the vývod): a
  person's ancestors on one large sheet, A4 to A0, portrait or landscape, as a 360° fan or a 180° half fan, with the
  family lines in a legend and a heading of the person's family ("Rodokmen Rybkových" for Miloslav Rybka, also from
  Rybková) or your own. The letters are sized for the paper; the page says how small the smallest ones will be and
  recommends the most generations that stay readable. "Tisk / PDF" prints just the sheet at its paper size and
  without margins (Chrome, Edge and Firefox set the size of "Save as PDF" by themselves). Every choice redraws the
  preview at once, and printing and the download always follow it; without JavaScript a "Zobrazit" button applies
  the choices.

- **Ancestor poster: tree layouts.** Besides the fans, the poster draws the ancestors as a tree growing upward
  (the person at the bottom) or from left to right, with lines between children and parents and dashed boxes for
  ancestors not found yet. All boxes of a generation have the same size of letters; narrow boxes write the names
  along themselves.

- **Ancestor poster: painted tree** ("Malovaný strom"): the person on a trunk growing from a grassy mound, a
  branch to every known ancestor and the names on ribbons and ovals – like old painted family trees, especially
  with the historical style. Men are in shades of blue and women in shades of old rose, turned a little by the
  family line. The tree is grown, not stamped: every branch bends its own way and is as thick as the number of
  ancestors it carries, forks rise out of the wood below, twigs end in sprays of leaves with an apple here and
  there, the ribbons sag and lean, and all outlines are drawn with an unsteady hand in ink over uneven washes. The
  width goes to the ancestors who are known, so a line known far back reaches over its shorter neighbours (the demo
  family's seven generations fit an A1 at 6.5 pt). The same tree is drawn every time. Vector only (no filters),
  sharp up to A0. Notes on the historical models are in `docs/research/painted-trees.md`.

- **Ancestor poster: historical style and SVG download.** "Styl: Historický" draws the poster on parchment with a
  double frame and ornaments, the title in a cartouche, the names in EB Garamond (self-hosted, SIL Open Font
  License), the family lines in muted colours and, in the trees, labels with cut corners. "Stáhnout SVG"
  (`/predci/{slug}/plakat.svg`) downloads the same poster as an SVG file with the fonts inside, for a print shop or
  further editing.

- **Numbered list of ancestors**: the choice of generations and transcriptions applies at once, like on the poster.

- **Generations: one table to read.** The columns of the generations stand under each other (every table used to
  size its columns by its own content), and from the 6th generation on the relation is just "předek v 6. generaci"
  without the chain of "pra" in brackets, which made the column far too wide.

- **Select boxes look like the text inputs** (same border, corners, background and font, with a drawn arrow).

### rodokmen-sync

- Unchanged: 1.2.0.

### Bundle format

- Unchanged: format 1.

## [1.1.0] - 2026-11-15

Scan viewer, WebP thumbnails, printing, GEDCOM export and rollback of a data release.

**Upgrading.** Docker: `docker compose pull && docker compose up -d` (the image now contains GD). Apache: optionally
install PHP's GD extension with JPEG and WebP (e.g. `php-gd`) for the WebP thumbnails – without it the pages load the
JPEGs as before; then `composer install --no-dev` and `pnpm install --frozen-lockfile --prod && pnpm build` as after
every update. Installed `rodokmen-sync` 1.1.0 keeps working; update it for `--rollback`.

### Website

- **GEDCOM export** ("Stáhnout GEDCOM" in the footer, `/export/rodokmen.ged`): the tree in GEDCOM 5.5.1 (UTF-8) for
  other genealogy software – the ancestors with birth, baptism, marriage and death (date and place from the facts,
  otherwise from the life span), the families of their parents with the full siblings, every register entry as a
  source cited with the scan number and the transcription, and everything else (trades, notes, evidence, other
  relatives) as notes.
- **Print and PDF**: a numbered list of a person's ancestors (vývod, `/predci/{slug}/tisk`, linked from the explorer
  and the person page) with their facts and register entries, optionally with the transcriptions, and a choice of
  generations; numbers count from the chosen person (father 2n, mother 2n + 1) and an ancestor met twice points to
  the first number. The print stylesheet prints in light colours without navigation and controls, keeps cards on one
  page, opens the transcriptions and writes out archive links; "Tisk / PDF" uses the browser's Save as PDF.
- **WebP thumbnails**: pages load smaller WebP copies of the scans and photos sized to the screen (`srcset`, 480,
  960 and 1440 px, never wider than the original). They are made with GD on the first request and kept in
  `var/cache/thumbs`; copies of changed images are replaced at once, and an upload through the API removes those of
  deleted images. Without GD's WebP support the pages load the JPEGs as before. The Docker image now has GD.
- **Scan viewer**: register scans and family photos open in a viewer with zoom (mouse wheel, pinch, double-click or
  double-tap, buttons, `+` / `-` / `0`) and pan (drag, arrow keys). The crop on the page shows at once and the full
  resolution replaces it when it has loaded.
- **Rollback** of a data release: `POST /api/sync/rollback` switches the website back to the previous release
  atomically. A commit now keeps the release shown before it (rather than the two newest), so a rollback is never
  undone by the next upload's cleanup.
- The attribute routes are cached in `var/cache/routes` instead of scanning the controllers with reflection on every
  request; the cache is rebuilt when the controllers or the installed packages change.
- The upload API compares files against the current `manifest.json` instead of hashing all the data on every
  plan and commit; only files changed after the manifest was written are hashed.

### rodokmen-sync 1.2.0

- `--rollback` switches the website back to the data of the previous upload (API target only).

### Bundle format

- Unchanged: format 1.

### Development

- Front-end tests: Vitest unit tests of the browser scripts (`tests/js`, part of `make check`) and Playwright
  end-to-end tests on the demo family (`tests/e2e`, `make test-e2e`, a new CI job) – a smoke test of every main page
  and the basic cases (login, logout, search, ancestor explorer, theme, mobile navigation).
- The demo family has an invented register scan (`tests/Support/demo`), so `make demo` and the end-to-end tests
  show the scan viewer.

## [1.0.0] - 2026-11-14

The first release.

### Website

- Private family tree website for genealogy projects made with the
  [rodokmen](https://github.com/sarsonj/rodokmen-skill) Claude Code skill: ancestor explorer, full tree, 360° fan
  chart, person pages with register entries, generations, map, register entries, photos and documents, stories,
  research log, open questions and search – Czech user interface, responsive, dark mode, print-friendly.
- **Password-only login** with a signed cookie. Wrong passwords are throttled per address (an IPv6 /64 counts as
  one) and for all visitors together; an attempt is checked and counted in one locked step, and browsers that have
  logged in before are not stopped by the shared limit, so an attack cannot lock the family out.
- **Everything is private**: scans and photos are streamed only to logged-in visitors; HTTPS with HSTS, a strict
  Content-Security-Policy that allows no third-party scripts (Leaflet is bundled, built with pnpm), and the other
  security headers.
- **Reverse proxies**: `SITE_TRUSTED_PROXIES` lists the proxies whose `X-Forwarded-For`, `-Proto` and `-Host` are
  believed; forwarded headers from anybody else are ignored (`SITE_TRUST_PROXY=1` still means "private networks").
- **Upload API** for `rodokmen-sync`: only changed files are sent, a new data release is built next to the current
  one and switched atomically; partial uploads are removed.
- **Operations**: Docker image for amd64 and arm64 with a health check (`/health`), pinned base images, Tracy log
  files rotated at 10 MB, old exception reports and throttle files removed.
- `make demo` serves a demo family on http://localhost:8081 (password `demo`).

### rodokmen-sync 1.1.0

- Exports a rodokmen project and publishes it on the website: over the upload API, rsync over SSH or into a local
  folder. Single file, Python 3.9+ standard library only.
- API requests are retried after a lost connection, a timeout or a temporary server error (honouring
  `Retry-After`), and missing files are uploaded in parallel (`--jobs`, default 4).

### Bundle format

- Format 1 (`manifest.json` with the SHA-256 and size of every file; `site.json`, `md/*.md`, `img/*.jpg`,
  `full/*.jpg`).

[Unreleased]: https://github.com/marekskopal/rodokmen-web/compare/v1.9.0...HEAD
[1.9.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.9.0
[1.8.1]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.8.1
[1.8.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.8.0
[1.7.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.7.0
[1.6.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.6.0
[1.5.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.5.0
[1.4.1]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.4.1
[1.4.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.4.0
[1.3.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.3.0
[1.2.1]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.2.1
[1.2.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.2.0
[1.1.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.1.0
[1.0.0]: https://github.com/marekskopal/rodokmen-web/releases/tag/v1.0.0
