</main>
<footer class="site-footer">
    <span><?= \Recipe\FooterMarkdownRenderer::render((string) $appConfig['footer_name']) ?></span>
    <nav class="footer-links" aria-label="Weitere Informationen">
        <?php foreach ($menuPages['footer'] ?? [] as $menuPage): ?>
            <a href="/page/<?= escape($menuPage['slug']) ?>" <?= ($path ?? '') === '/page/' . $menuPage['slug'] ? 'aria-current="page"' : '' ?>><?= escape($menuPage['title']) ?></a>
        <?php endforeach; ?>
        <?php if (is_string($appConfig['privacy_url']) && $appConfig['privacy_url'] !== ''): ?>
            <?= \Recipe\FooterMarkdownRenderer::renderLinkSetting($appConfig['privacy_url'], 'Datenschutzerklärung') ?>
        <?php endif; ?>
        <?php if (is_string($appConfig['imprint_url']) && $appConfig['imprint_url'] !== ''): ?>
            <?= \Recipe\FooterMarkdownRenderer::renderLinkSetting($appConfig['imprint_url'], 'Impressum') ?>
        <?php endif; ?>
    </nav>
</footer>
<?php
$flashToast = \Recipe\Toast::message($flash ?? null);
$flashToastIsError = $flashToast !== null && !empty($flash['error']);
$flashToastIsSuccess = $flashToast !== null && !$flashToastIsError;
?>
<div class="toast<?= $flashToast !== null ? ' toast-visible' : '' ?><?= $flashToastIsError ? ' toast-error' : '' ?><?= $flashToastIsSuccess ? ' toast-success' : '' ?>" data-toast role="<?= $flashToastIsError ? 'alert' : 'status' ?>" aria-live="<?= $flashToastIsError ? 'assertive' : 'polite' ?>" aria-atomic="true" <?= $flashToast !== null ? 'data-flash-message="' . escape($flashToast) . '" data-flash-type="' . ($flashToastIsError ? 'error' : 'success') . '"' : '' ?>><?= $flashToast !== null ? escape($flashToast) : '' ?></div>
</body>
</html>