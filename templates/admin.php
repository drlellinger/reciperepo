<?php
// Rezept- und Bildliste blättern unabhängig voneinander; jeder Link übernimmt den Zustand der anderen Liste.
$adminUrl = static function (array $overrides = [], string $fragment = '') use ($search, $sort, $perPage, $page, $imagePagination): string {
    $defaults = ['q' => '', 'sort' => 'date', 'perPage' => 10, 'page' => 1, 'imagePage' => 1];
    $query = array_merge(
        ['q' => $search, 'sort' => $sort, 'perPage' => $perPage, 'page' => $page, 'imagePage' => $imagePagination['page']],
        $overrides,
    );
    $query = array_filter($query, static fn ($value, string $key): bool => (string) $value !== (string) $defaults[$key], ARRAY_FILTER_USE_BOTH);

    return '/admin' . ($query === [] ? '' : '?' . http_build_query($query)) . ($fragment === '' ? '' : '#' . $fragment);
};
?>
<section class="admin-heading">
    <div>
        <h1>Verwaltung</h1>
    </div>
    <div class="admin-meta">
        <span class="admin-count"><?= $totalCount ?> <?= $totalCount === 1 ? 'Rezept' : 'Rezepte' ?></span>
        <span class="admin-version">Version <?= escape($appConfig['version'] ?? '') ?></span>
    </div>
</section>

<div class="upload-panels">
    <section class="admin-section upload-panel" aria-labelledby="recipe-upload-title">
        <h2 id="recipe-upload-title">Rezept- und Seiten-YAML</h2>
        <form class="upload-form" method="post" action="/admin/upload" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= escape($csrfToken) ?>">
            <div class="file-field">
                <div class="file-field-header">
                    <label class="file-field-label" for="recipe-file">YAML-Dateien · jeweils maximal 1 MB</label>
                    <button class="button button-copy" type="button" data-copy="<?= escape($llmAuthoring) ?>" data-copy-message="Anweisungen für YAML-Konvertierung für KI-Sprachmodelle kopiert.">LLM-Anleitung kopieren</button>
                </div>
                <input id="recipe-file" type="file" name="recipe[]" accept=".yaml,.yml,application/yaml,text/yaml" multiple required>
            </div>
            <button class="button button-primary" type="submit">YAML importieren</button>
        </form>
    </section>

    <section class="admin-section upload-panel" aria-labelledby="image-upload-title">
        <h2 id="image-upload-title">Rezeptbilder</h2>
        <form class="upload-form" method="post" action="/admin/upload-image" enctype="multipart/form-data">
            <input type="hidden" name="_csrf" value="<?= escape($csrfToken) ?>">
            <label class="file-field" for="image-file">
                <span class="file-field-label">Bilder · JPEG, PNG, GIF oder WebP · jeweils maximal 8 MB</span>
                <input id="image-file" type="file" name="image[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>
            </label>
            <button class="button button-primary" type="submit">Bild hochladen</button>
        </form>
    </section>
</div>

<section class="admin-section" aria-labelledby="recipes-title">
    <h2 id="recipes-title">Rezepte</h2>
    <form class="collection-controls admin-controls" method="get" action="/admin">
        <label>
            <span>Rezepte suchen</span>
            <input type="search" name="q" value="<?= escape($search) ?>" placeholder="Name">
        </label>
        <label>
            <span>Sortieren nach</span>
            <select name="sort">
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option>
                <option value="date" <?= $sort === 'date' ? 'selected' : '' ?>>Zuletzt geändert</option>
            </select>
        </label>
        <label>
            <span>Rezepte pro Seite</span>
            <select name="perPage">
                <?php foreach ([5, 10, 20, 50] as $choice): ?>
                    <option value="<?= $choice ?>" <?= $perPage === $choice ? 'selected' : '' ?>><?= $choice ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php if ($imagePagination['page'] > 1): ?>
            <input type="hidden" name="imagePage" value="<?= $imagePagination['page'] ?>">
        <?php endif; ?>
        <button class="button button-filter" type="submit">Anwenden</button>
        <?php if ($search !== '' || $sort !== 'date' || $perPage !== 10): ?>
            <a class="reset-link" href="<?= escape($adminUrl(['q' => '', 'sort' => 'date', 'perPage' => 10, 'page' => 1])) ?>">Zurücksetzen</a>
        <?php endif; ?>
    </form>
    <?php if ($totalCount === 0): ?>
        <p class="quiet-message"><?= $search === '' ? 'Noch keine Rezepte vorhanden.' : 'Keine Rezepte für diese Suche gefunden.' ?></p>
    <?php else: ?>
        <ul class="admin-list">
            <?php foreach ($items as $item): ?>
                <li>
                    <a href="/recipe/<?= escape($item['slug']) ?>"><?= escape($item['recipe']['title']) ?></a>
                    <form method="post" action="/admin/delete/<?= escape($item['slug']) ?>" data-confirm="Dieses Rezept löschen?">
                        <input type="hidden" name="_csrf" value="<?= escape($csrfToken) ?>">
                        <button class="button button-quiet-danger" type="submit" aria-label="<?= escape('Rezept ' . $item['recipe']['title'] . ' löschen') ?>">Löschen</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Seitennavigation Rezepte">
            <?php if ($page > 1): ?>
                <a href="<?= escape($adminUrl(['page' => $page - 1])) ?>">Vorherige</a>
            <?php endif; ?>
            <span><?= $visibleStart ?>–<?= $visibleEnd ?> von <?= $totalCount ?></span>
            <?php if ($page < $pageCount): ?>
                <a href="<?= escape($adminUrl(['page' => $page + 1])) ?>">Nächste</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<?php if ($imagePagination['total'] > 0): ?>
    <section class="admin-section" aria-labelledby="image-list-title">
        <h2 id="image-list-title">Hochgeladene Bilder</h2>
        <ul class="image-list">
            <?php foreach ($images as $image): ?>
                <?php $imageUrl = absolutePublicUrl($image['url'], $siteOrigin); ?>
                <li class="image-list-item">
                    <span class="asset-frame asset-frame-preview"><img src="<?= escape($image['url']) ?>" alt="" loading="lazy"></span>
                    <input type="text" value="<?= escape($imageUrl) ?>" readonly aria-label="Bild-URL">
                    <?php
                    $imageFilename = basename($image['url']);
                    $usedInRecipes = $imageUsage['recipes'][$imageFilename] ?? [];
                    $usedInPages = $imageUsage['pages'][$imageFilename] ?? [];
                    $usedIn = array_merge($usedInRecipes, $usedInPages);
                    $usageTooltipId = 'image-usage-' . pathinfo($imageFilename, PATHINFO_FILENAME);
                    ?>
                    <?php if ($usedIn === []): ?>
                        <span class="admin-list-note">Nicht verwendet</span>
                    <?php else: ?>
                        <span class="admin-list-note usage-note" tabindex="0" aria-describedby="<?= escape($usageTooltipId) ?>">
                            <?= count($usedIn) ?>× verwendet
                            <span class="usage-tooltip" id="<?= escape($usageTooltipId) ?>" role="tooltip">
                                <?php if ($usedInRecipes !== []): ?>
                                    <span class="usage-tooltip-group"><?= count($usedInRecipes) === 1 ? 'Rezept' : 'Rezepte' ?>: <?= escape(implode(', ', $usedInRecipes)) ?></span>
                                <?php endif; ?>
                                <?php if ($usedInPages !== []): ?>
                                    <span class="usage-tooltip-group"><?= count($usedInPages) === 1 ? 'Seite' : 'Seiten' ?>: <?= escape(implode(', ', $usedInPages)) ?></span>
                                <?php endif; ?>
                            </span>
                        </span>
                    <?php endif; ?>
                    <button class="button button-copy" type="button" data-copy="<?= escape($imageUrl) ?>">Kopieren</button>
                    <?php
                    $confirmMessage = $usedIn === []
                        ? 'Dieses Bild löschen?'
                        : 'Dieses Bild wird noch verwendet in: ' . implode(', ', $usedIn) . '. Es fehlt dort nach dem Löschen. Trotzdem löschen?';
                    $returnQuery = (string) parse_url($adminUrl(), PHP_URL_QUERY);
                    ?>
                    <form method="post" action="<?= escape('/admin/delete-image/' . $imageFilename . ($returnQuery === '' ? '' : '?' . $returnQuery)) ?>" data-confirm="<?= escape($confirmMessage) ?>">
                        <input type="hidden" name="_csrf" value="<?= escape($csrfToken) ?>">
                        <button class="button button-quiet-danger" type="submit" aria-label="<?= escape('Bild ' . $imageFilename . ' löschen') ?>">Löschen</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php if ($imagePagination['pageCount'] > 1): ?>
            <nav class="pagination" aria-label="Seitennavigation Bilder">
                <?php if ($imagePagination['page'] > 1): ?>
                    <a href="<?= escape($adminUrl(['imagePage' => $imagePagination['page'] - 1], 'image-list-title')) ?>">Vorherige</a>
                <?php endif; ?>
                <span><?= $imagePagination['start'] ?>–<?= $imagePagination['end'] ?> von <?= $imagePagination['total'] ?></span>
                <?php if ($imagePagination['page'] < $imagePagination['pageCount']): ?>
                    <a href="<?= escape($adminUrl(['imagePage' => $imagePagination['page'] + 1], 'image-list-title')) ?>">Nächste</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="admin-section" aria-labelledby="pages-title">
    <h2 id="pages-title">Seiten</h2>
    <?php if ($pages === []): ?>
        <p class="quiet-message">Noch keine eigenen Seiten vorhanden.</p>
    <?php else: ?>
        <ul class="admin-list">
            <?php $returnQuery = (string) parse_url($adminUrl(), PHP_URL_QUERY); ?>
            <?php $menuNames = ['header' => 'Kopfzeile', 'footer' => 'Fußzeile']; ?>
            <?php foreach ($pages as $pageItem): ?>
                <li>
                    <a href="/page/<?= escape($pageItem['slug']) ?>"><?= escape($pageItem['page']['title']) ?></a>
                    <div class="admin-list-actions">
                        <?php $pageMenus = array_map(static fn (string $menu): string => $menuNames[$menu], (new Recipe\PageValidator())->menus($pageItem['page'])); ?>
                        <span class="admin-list-note"><?= escape($pageMenus === [] ? 'Ohne Menülink' : 'In der ' . implode(' und ', $pageMenus)) ?></span>
                        <form method="post" action="<?= escape('/admin/delete-page/' . $pageItem['slug'] . ($returnQuery === '' ? '' : '?' . $returnQuery)) ?>" data-confirm="Diese Seite löschen?">
                            <input type="hidden" name="_csrf" value="<?= escape($csrfToken) ?>">
                            <button class="button button-quiet-danger" type="submit" aria-label="<?= escape('Seite ' . $pageItem['page']['title'] . ' löschen') ?>">Löschen</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>