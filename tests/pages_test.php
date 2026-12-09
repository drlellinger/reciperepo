<?php
declare(strict_types=1);

if (!function_exists('escape')) {
    function escape(string|int|float|null $value): string
    {
        return (new Recipe\Html())->escape($value);
    }
}

function runPageTests(): void
{
    $yaml = <<<'YAML'
version: 1
type: page
title: Datenschutz
summary: Hinweise zum Datenschutz.
menu: footer
blocks:
    - type: heading
      text: Verantwortliche Stelle
    - type: text
      text: "Hier steht **dein** Text."
    - type: image
      url: /uploads/images/aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg
      alt: Ein Bild
    - type: link
      url: https://example.org/kontakt
      label: Kontakt
YAML;

    check((new Recipe\PageValidator())->isPage($yaml), 'YAML mit type: page wird als Seite erkannt.');
    check(!(new Recipe\PageValidator())->isPage("version: 1\ntitle: Zitronenreis\nblocks: []\n"), 'Rezepte ohne type werden nicht als Seite erkannt.');
    check(!(new Recipe\PageValidator())->isPage("version: 1\n  title: [kaputt"), 'Nicht lesbares YAML wird nicht als Seite erkannt.');

    $page = (new Recipe\PageValidator())->parse($yaml);
    check($page['title'] === 'Datenschutz' && $page['menu'] === 'footer' && count($page['blocks']) === 4, 'Gültige Seite wird mit Menü und Blöcken gelesen.');
    check((new Recipe\PageValidator())->parse(str_replace("menu: footer\n", '', $yaml))['title'] === 'Datenschutz', 'Das Menü ist optional.');
    check((new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: header', $yaml))['menu'] === 'header', 'Seiten können in der Kopfzeile verlinkt werden.');

    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: sidebar', $yaml)), 'Unbekannte Menüs werden abgelehnt.');
    check((new Recipe\PageValidator())->menus((new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: [header, footer]', $yaml))) === ['header', 'footer'], 'Eine Seite kann in mehreren Menüs verlinkt werden.');
    check((new Recipe\PageValidator())->menus($page) === ['footer'], 'Ein einzelner Menüwert wird als Liste geliefert.');
    check((new Recipe\PageValidator())->menus(['title' => 'Ohne']) === [], 'Ohne menu gibt es keine Menüs.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: []', $yaml)), 'Eine leere Menüliste wird abgelehnt.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: [header, header]', $yaml)), 'Doppelte Menüs werden abgelehnt.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: [header, sidebar]', $yaml)), 'Unbekannte Menüs in Listen werden abgelehnt.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('menu: footer', 'menu: { header: true }', $yaml)), 'Menüs als Zuordnung werden abgelehnt.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('type: page', 'type: recipe', $yaml)), 'Seiten benötigen type: page.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('version: 1', 'version: 2', $yaml)), 'Seiten benötigen version: 1.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace("menu: footer\n", "menu: footer\ntags: [Recht]\n", $yaml)), 'Rezeptfelder wie tags sind in Seiten nicht erlaubt.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace("      text: \"Hier steht **dein** Text.\"", "      text: \"Hier steht **dein** Text.\"\n      duration: 5", $yaml)), 'Zeitangaben in Seitenblöcken werden abgelehnt.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('title: Datenschutz', 'title: ""', $yaml)), 'Seiten benötigen einen Titel.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(preg_replace('/blocks:.*\z/s', '', $yaml)), 'Seiten benötigen eine Blockliste.');
    rejects(static fn () => (new Recipe\PageValidator())->parse(str_replace('url: https://example.org/kontakt', 'url: javascript:alert(1)', $yaml)), 'Unsichere Links werden in Seiten abgelehnt.');
    rejects(static fn () => (new Recipe\RecipeValidator())->parse($yaml), 'Eine Seite wird nicht als Rezept akzeptiert.');

    $directory = sys_get_temp_dir() . '/recipe-page-tests-' . bin2hex(random_bytes(6));
    try {
        $repository = new Recipe\PageRepository($directory . '/pages');
        check($repository->all() === [] && $repository->menus() === ['header' => [], 'footer' => []], 'Ohne Seitenverzeichnis gibt es keine Seiten und leere Menüs.');
        check(!is_dir($directory . '/pages'), 'Das Lesen legt kein Seitenverzeichnis an.');

        check($repository->save($yaml, $page) === 'datenschutz', 'Seiten werden unter dem Slug ihres Titels gespeichert.');
        $about = str_replace(['title: Datenschutz', 'menu: footer'], ['title: Über diese Sammlung', 'menu: [header, footer]'], $yaml);
        $aboutSlug = $repository->save($about, (new Recipe\PageValidator())->parse($about));
        $hidden = str_replace(['title: Datenschutz', "menu: footer\n"], ['title: Allergene', ''], $yaml);
        $repository->save($hidden, (new Recipe\PageValidator())->parse($hidden));

        check(array_column(array_column($repository->all(), 'page'), 'title') === ['Allergene', 'Datenschutz', 'Über diese Sammlung'], 'Seiten werden nach Titel sortiert.');
        check($repository->menus() === [
            'header' => [['slug' => $aboutSlug, 'title' => 'Über diese Sammlung']],
            'footer' => [['slug' => 'datenschutz', 'title' => 'Datenschutz'], ['slug' => $aboutSlug, 'title' => 'Über diese Sammlung']],
        ], 'Seiten erscheinen in jedem ihrer Menüs, Seiten ohne menu in keinem.');
        check($repository->find('datenschutz')['yaml'] === $yaml, 'Gespeicherte Seiten lassen sich unverändert wiederfinden.');
        check($repository->find('gibt-es-nicht') === null, 'Unbekannte Seiten ergeben null.');

        $updated = str_replace('Hier steht', 'Neu steht', $yaml);
        $repository->save($updated, (new Recipe\PageValidator())->parse($updated));
        check(count($repository->all()) === 3 && str_contains($repository->find('datenschutz')['yaml'], 'Neu steht'), 'Gleicher Titel ersetzt die bestehende Seite.');

        check(Recipe\ImageRepository::usage([$page]) === ['aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg' => ['Datenschutz']], 'Die Bildverwendung berücksichtigt auch Seiten.');

        rejectsAny(static fn () => $repository->find('../geheim'), 'Ungültige Seitennamen werden abgelehnt.');
        check($repository->delete('datenschutz'), 'Seiten lassen sich löschen.');
        check(!$repository->delete('datenschutz'), 'Gelöschte Seiten können nicht erneut gelöscht werden.');
    } finally {
        foreach (glob($directory . '/pages/*') ?: [] as $file) {
            unlink($file);
        }
        foreach ([$directory . '/pages', $directory] as $folder) {
            if (is_dir($folder)) {
                rmdir($folder);
            }
        }
    }

    $pageItem = ['slug' => 'datenschutz', 'page' => $page];
    $blocksHtml = '<p>Inhalt</p>';
    ob_start();
    require dirname(__DIR__) . '/templates/page.php';
    $pageHtml = (string) ob_get_clean();
    check(str_contains($pageHtml, '<h1>Datenschutz</h1>') && str_contains($pageHtml, '<p>Inhalt</p>'), 'Die Seitenansicht zeigt Titel und Inhalt.');
    check(!str_contains($pageHtml, 'herunterladen') && !str_contains($pageHtml, 'teilen'), 'Die Seitenansicht hat keine Rezeptaktionen.');

    $appConfig = ['footer_name' => 'Sammlung', 'privacy_url' => null, 'imprint_url' => '/impressum'];
    $menuPages = ['header' => [], 'footer' => [['slug' => 'datenschutz', 'title' => 'Datenschutz & Cookies']]];
    $path = '/page/datenschutz';
    ob_start();
    require dirname(__DIR__) . '/templates/footer.php';
    $footerHtml = (string) ob_get_clean();
    check(str_contains($footerHtml, '<a href="/page/datenschutz" aria-current="page">Datenschutz &amp; Cookies</a>'), 'Seiten mit menu: footer erscheinen als Link in der Fußzeile.');
    check(str_contains($footerHtml, '<a href="/impressum">Impressum</a>'), 'Konfigurierte Footer-Links bleiben erhalten.');
}
