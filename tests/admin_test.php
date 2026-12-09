<?php
declare(strict_types=1);

if (!function_exists('absolutePublicUrl')) {
    function absolutePublicUrl(string $url, string $origin): string
    {
        return $origin . $url;
    }
}

function renderAdminTemplate(array $variables): string
{
    $images = $variables['images'] ?? [];
    $defaults = [
        'totalCount' => 0,
        'csrfToken' => 'test-csrf-token',
        'items' => [],
        'search' => '',
        'sort' => 'date',
        'perPage' => 10,
        'page' => 1,
        'pageCount' => 1,
        'visibleStart' => 0,
        'visibleEnd' => 0,
        'images' => $images,
        'imagePagination' => \Recipe\Pagination::slice($images, 1, 20),
        'imageUsage' => [],
        'pages' => [],
        'llmAuthoring' => '',
        'siteOrigin' => 'https://example.org',
        'appConfig' => ['version' => require dirname(__DIR__) . '/config/version.php'],
    ];
    extract(array_merge($defaults, $variables));

    ob_start();
    require dirname(__DIR__) . '/templates/admin.php';
    return (string) ob_get_clean();
}

function runAdminTests(): void
{
    $llmAuthoringPath = dirname(__DIR__) . '/docs/llm-yaml-authoring.md';
    $llmAuthoring = file_get_contents($llmAuthoringPath);
    check(is_string($llmAuthoring) && $llmAuthoring !== '', 'LLM-Anleitung ist für die Admin-Ansicht verfügbar.');

    $html = renderAdminTemplate([
        'images' => [['url' => '/uploads/images/test.jpg']],
        'llmAuthoring' => $llmAuthoring,
    ]);

    $matched = preg_match(
        '~<button class="button button-copy" type="button" data-copy="([^"]*)" data-copy-message="([^"]*)">LLM-Anleitung kopieren</button>~',
        $html,
        $match,
    );
    check($matched === 1, 'Admin-Ansicht rendert den Kopierbutton für die LLM-Anleitung.');
    check(htmlspecialchars_decode($match[1], ENT_QUOTES) === $llmAuthoring, 'Kopierbutton enthält den vollständigen Inhalt der LLM-Anleitung.');
    check($match[2] === 'Anweisungen für YAML-Konvertierung für KI-Sprachmodelle kopiert.', 'Kopierbutton enthält die passende Erfolgsmeldung.');
    check(str_contains($html, '<span class="admin-version">Version 1.0.0</span>'), 'Admin-Ansicht zeigt die Version aus der separaten Konfigurationsdatei.');
    check(str_contains($html, '<span class="asset-frame asset-frame-preview"><img src="/uploads/images/test.jpg" alt="" loading="lazy"></span>'), 'Admin-Bildvorschauen erhalten den Ladezustand.');
    check(!str_contains($html, 'Seitennavigation Bilder'), 'Bei nur einer Bilderseite wird keine Bilder-Seitennavigation gerendert.');
    check(str_contains($html, '<form method="post" action="/admin/delete-image/test.jpg" data-confirm="Dieses Bild löschen?">'), 'Jedes Bild erhält ein Löschformular mit Rückfrage.');
    check(preg_match('~action="/admin/delete-image/test\.jpg"[^>]*>\s*<input type="hidden" name="_csrf" value="test-csrf-token">~', $html) === 1, 'Das Löschformular für Bilder enthält das CSRF-Token.');
    check(str_contains($html, 'aria-label="Bild test.jpg löschen">Löschen</button>'), 'Der Löschbutton benennt das Bild für Screenreader.');

    check(str_contains($html, '<span class="admin-list-note">Nicht verwendet</span>'), 'Unbenutzte Bilder werden als nicht verwendet gekennzeichnet.');
    check(!str_contains($html, 'role="tooltip"'), 'Unbenutzte Bilder haben keinen Verwendungs-Tooltip.');

    $usedHtml = renderAdminTemplate([
        'images' => [['url' => '/uploads/images/test.jpg']],
        'imageUsage' => [
            'recipes' => ['test.jpg' => ['Zitronenreis', 'Linsen & Reis']],
            'pages' => ['test.jpg' => ['Impressum']],
        ],
    ]);
    check(str_contains($usedHtml, 'data-confirm="Dieses Bild wird noch verwendet in: Zitronenreis, Linsen &amp; Reis, Impressum. Es fehlt dort nach dem Löschen. Trotzdem löschen?"'), 'Die Rückfrage warnt, wenn das Bild noch in Rezepten oder Seiten verwendet wird.');
    check(preg_match('~<span class="admin-list-note usage-note" tabindex="0" aria-describedby="image-usage-test">\s*3× verwendet~', $usedHtml) === 1, 'Die Bildliste zeigt, wie oft ein Bild verwendet wird, und ist per Tastatur erreichbar.');
    check(str_contains($usedHtml, '<span class="usage-tooltip" id="image-usage-test" role="tooltip">'), 'Der Tooltip ist mit dem Verwendungshinweis verknüpft.');
    check(str_contains($usedHtml, '<span class="usage-tooltip-group">Rezepte: Zitronenreis, Linsen &amp; Reis</span>') && str_contains($usedHtml, '<span class="usage-tooltip-group">Seite: Impressum</span>'), 'Der Tooltip nennt Rezepte und Seiten getrennt.');
    check(strpos($usedHtml, 'usage-note') < strpos($usedHtml, '>Kopieren</button>'), 'Der Verwendungshinweis steht vor den Aktionsbuttons.');

    $recipeOnlyHtml = renderAdminTemplate([
        'images' => [['url' => '/uploads/images/test.jpg']],
        'imageUsage' => ['recipes' => ['test.jpg' => ['Zitronenreis']], 'pages' => []],
    ]);
    check(str_contains($recipeOnlyHtml, '<span class="usage-tooltip-group">Rezept: Zitronenreis</span>') && !str_contains($recipeOnlyHtml, 'Seite:'), 'Nur verwendete Gruppen erscheinen im Tooltip.');

    check(str_contains($html, 'Noch keine eigenen Seiten vorhanden.'), 'Ohne Seiten erklärt die Verwaltung, wie Seiten angelegt werden.');
    $recipesPosition = strpos($html, 'id="recipes-title"');
    $imagesPosition = strpos($html, 'id="image-list-title"');
    $pagesPosition = strpos($html, 'id="pages-title"');
    check($recipesPosition !== false && $imagesPosition !== false && $pagesPosition !== false && $recipesPosition < $imagesPosition && $imagesPosition < $pagesPosition, 'Die Verwaltung zeigt Rezepte, dann Bilder, dann Seiten.');
    $pagesHtml = renderAdminTemplate([
        'pages' => [
            ['slug' => 'datenschutz', 'page' => ['title' => 'Datenschutz', 'menu' => 'footer']],
            ['slug' => 'allergene', 'page' => ['title' => 'Allergene & Hinweise']],
            ['slug' => 'kontakt', 'page' => ['title' => 'Kontakt', 'menu' => ['header', 'footer']]],
        ],
    ]);
    check(str_contains($pagesHtml, '<a href="/page/datenschutz">Datenschutz</a>') && str_contains($pagesHtml, 'In der Fußzeile'), 'Die Verwaltung listet Seiten mit ihrem Menü.');
    check(str_contains($pagesHtml, '<a href="/page/allergene">Allergene &amp; Hinweise</a>') && str_contains($pagesHtml, 'Ohne Menülink'), 'Seiten ohne Menü werden als solche gekennzeichnet.');
    check(preg_match('~<form method="post" action="/admin/delete-page/datenschutz" data-confirm="Diese Seite löschen\?">\s*<input type="hidden" name="_csrf" value="test-csrf-token">~', $pagesHtml) === 1, 'Seiten haben ein Löschformular mit Rückfrage und CSRF-Token.');
    check(str_contains($pagesHtml, 'aria-label="Seite Allergene &amp; Hinweise löschen"'), 'Der Löschbutton benennt die Seite für Screenreader.');
    check(str_contains($pagesHtml, 'In der Kopfzeile und Fußzeile'), 'Seiten in mehreren Menüs nennen alle Menüs.');

    $emptyHtml = renderAdminTemplate([]);
    check(!str_contains($emptyHtml, 'Hochgeladene Bilder'), 'Ohne Bilder wird der Bildabschnitt nicht gerendert.');

    $allImages = [];
    for ($number = 1; $number <= 45; $number++) {
        $allImages[] = ['url' => sprintf('/uploads/images/%032d.jpg', $number)];
    }

    $first = \Recipe\Pagination::slice($allImages, 1, 20);
    check(count($first['items']) === 20 && $first['pageCount'] === 3 && $first['start'] === 1 && $first['end'] === 20 && $first['total'] === 45, 'Die erste Bilderseite enthält 20 von 45 Bildern.');
    $last = \Recipe\Pagination::slice($allImages, 3, 20);
    check(count($last['items']) === 5 && $last['start'] === 41 && $last['end'] === 45 && $last['items'][0] === $allImages[40], 'Die letzte Bilderseite enthält die restlichen Bilder.');
    check(\Recipe\Pagination::slice($allImages, 99, 20)['page'] === 3, 'Eine zu große Seitenzahl wird auf die letzte Seite begrenzt.');
    check(\Recipe\Pagination::slice($allImages, -4, 20)['page'] === 1, 'Eine ungültige Seitenzahl wird auf die erste Seite begrenzt.');
    $none = \Recipe\Pagination::slice([], 2, 20);
    check($none['items'] === [] && $none['page'] === 1 && $none['pageCount'] === 1 && $none['start'] === 0 && $none['end'] === 0, 'Eine leere Liste ergibt genau eine leere Seite.');

    $middle = \Recipe\Pagination::slice($allImages, 2, 20);
    $pagedHtml = renderAdminTemplate([
        'images' => $middle['items'],
        'imagePagination' => $middle,
        'totalCount' => 30,
        'search' => 'Reis & Co',
        'page' => 2,
        'pageCount' => 3,
        'visibleStart' => 11,
        'visibleEnd' => 20,
    ]);
    check(str_contains($pagedHtml, '/uploads/images/' . sprintf('%032d', 21) . '.jpg') && !str_contains($pagedHtml, '/uploads/images/' . sprintf('%032d', 20) . '.jpg'), 'Die Admin-Ansicht zeigt nur die Bilder der aktuellen Seite.');
    check(str_contains($pagedHtml, '<nav class="pagination" aria-label="Seitennavigation Bilder">'), 'Bei mehreren Bilderseiten wird eine eigene Seitennavigation gerendert.');
    check(str_contains($pagedHtml, '<span>21–40 von 45</span>'), 'Die Bilder-Seitennavigation zeigt den sichtbaren Bereich.');
    check(str_contains($pagedHtml, 'href="/admin?q=Reis+%26+Co&amp;page=2#image-list-title">Vorherige</a>'), 'Der Link zur vorherigen Bilderseite behält den Rezeptzustand und springt zum Bildabschnitt.');
    check(str_contains($pagedHtml, 'href="/admin?q=Reis+%26+Co&amp;page=2&amp;imagePage=3#image-list-title">Nächste</a>'), 'Der Link zur nächsten Bilderseite behält den Rezeptzustand.');
    check(str_contains($pagedHtml, 'href="/admin?q=Reis+%26+Co&amp;page=3&amp;imagePage=2">Nächste</a>'), 'Die Rezept-Seitennavigation behält die aktuelle Bilderseite.');
    check(str_contains($pagedHtml, '<input type="hidden" name="imagePage" value="2">'), 'Das Rezept-Filterformular behält die aktuelle Bilderseite.');
    check(str_contains($pagedHtml, 'action="/admin/delete-image/' . sprintf('%032d', 21) . '.jpg?q=Reis+%26+Co&amp;page=2&amp;imagePage=2"'), 'Das Löschen eines Bildes behält Listenzustand und Bilderseite.');
    check(str_contains($pagedHtml, 'class="reset-link" href="/admin?imagePage=2"'), 'Zurücksetzen der Rezeptfilter behält die aktuelle Bilderseite.');
}
