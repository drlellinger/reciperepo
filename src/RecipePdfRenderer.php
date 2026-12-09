<?php
declare(strict_types=1);

namespace Recipe;

use Dompdf\Dompdf;
use Dompdf\Options;

final class RecipePdfRenderer
{
    private const STYLES = '
@page { size: A4 portrait; margin: 17mm 18mm 19mm; }
body { color: #1d312a; font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.55; }
.brand { padding-bottom: 12px; border-bottom: 1px solid #d5dfd8; color: #194b38; font-size: 12pt; font-weight: bold; }
.brand-mark, .brand-logo { display: inline-block; width: 28px; height: 28px; margin-right: 7px; vertical-align: middle; }
.brand-mark { display: inline-block; border-radius: 50%; background: #194b38; color: #fff; font-size: 15pt; line-height: 28px; text-align: center; }
.brand-logo { object-fit: contain; }
.recipe-heading { padding: 24px 0 17px; border-bottom: 1px solid #d5dfd8; }
.tags { margin-bottom: 8px; }
.tag { display: inline-block; margin: 0 5px 4px 0; padding: 3px 8px; border-radius: 10px; background: #e5eee7; color: #244d39; font-size: 8pt; }
h1 { margin: 0; color: #1d312a; font-size: 27pt; line-height: 1.15; }
.recipe-content { padding-top: 15px; }
h2 { margin: 22px 0 9px; color: #194b38; font-size: 16pt; page-break-after: avoid; }
.recipe-section-heading { display: table; width: 100%; page-break-inside: avoid; page-break-after: avoid; }
.recipe-section-heading h2, .recipe-section-heading .recipe-times { display: table-cell; vertical-align: middle; }
.recipe-section-heading .recipe-times { width: 1%; padding-left: 12px; text-align: right; white-space: nowrap; }
.recipe-block { display: table; width: 100%; }
.recipe-block-content, .recipe-block > .recipe-times { display: table-cell; vertical-align: middle; }
.recipe-block > .recipe-times { width: 1%; padding-left: 12px; color: #194b38; font-weight: bold; text-align: right; white-space: nowrap; }
.recipe-times, .recipe-summary-times { display: inline-flex; flex-direction: column; gap: 4px; }
.recipe-summary-times { margin-top: 10px; }
.recipe-duration, .recipe-waiting { display: inline-block; padding: 3px 7px; border: 1px solid #d5dfd8; border-radius: 10px; white-space: nowrap; }
.recipe-duration { background: #e5eee7; color: #194b38; }
.recipe-waiting { border-color: #e5d7a8; background: #f7efd7; color: #765518; }
.duration-icon { width: 9pt; height: 9pt; vertical-align: -1pt; }
.recipe-copy { margin: 0 0 16px; line-height: 1.7; }
table { width: 100%; margin: 15px 0 20px; border-collapse: collapse; page-break-inside: avoid; }
caption { padding: 6px; color: #194b38; font-weight: bold; text-align: left; }
th, td { padding: 7px 9px; border-bottom: 1px solid #d5dfd8; text-align: left; }
th { background: #e9f0ea; color: #194b38; }
tr { page-break-inside: avoid; }
.recipe-media { margin: 16px 0; page-break-inside: avoid; }
.recipe-media img { display: block; max-width: 100%; max-height: 145mm; }
figcaption, .media-note { color: #5f7067; font-size: 9pt; }
.recipe-link { margin: 12px 0; }
a { color: #28664e; }
';

    public function __construct(
        private readonly string $publicRoot,
        private readonly Html $html = new Html(),
        private readonly PdfTimeBadges $times = new PdfTimeBadges(),
    ) {
    }

    public function render(array $item, array $appConfig): string
    {
        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', $this->publicRoot);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->document($item, $appConfig), 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Jedes Dokument erhält eine eigene Bildquelle und damit ein eigenes Kontingent an externen Bildern.
     */
    private function document(array $item, array $appConfig): string
    {
        $images = new PdfImageSource($this->publicRoot);
        $recipe = $item['recipe'];
        $brand = $this->brandMark($appConfig, $images) . '<span>' . $this->html->escape($appConfig['site_name'] ?? '') . '</span>';
        $heading = '<div class="tags">' . $this->tags($recipe) . '</div><h1>' . $this->html->escape($recipe['title']) . '</h1>'
            . $this->times->forRecipe($recipe);
        $blocks = (new PdfBlockRenderer($images))->render($recipe['blocks']);

        return '<!doctype html>
<html lang="de"><head><meta charset="UTF-8"><style>' . self::STYLES . '</style></head><body>
<header class="brand">' . $brand . '</header>
<section class="recipe-heading">' . $heading . '</section>
<main class="recipe-content">' . $blocks . '</main>
</body></html>';
    }

    private function brandMark(array $appConfig, PdfImageSource $images): string
    {
        $logoSource = is_string($appConfig['logo_image'] ?? null) ? $images->resolve($appConfig['logo_image']) : null;
        if ($logoSource === null) {
            return '<span class="brand-mark">' . $this->html->escape($appConfig['logo_text'] ?? '') . '</span>';
        }

        return '<img class="brand-logo" src="' . $this->html->escape($logoSource) . '" alt="' . $this->html->escape($appConfig['logo_alt'] ?? '') . '">';
    }

    private function tags(array $recipe): string
    {
        $tags = '';
        foreach ($recipe['tags'] ?? [] as $tag) {
            $tags .= '<span class="tag">' . $this->html->escape($tag) . '</span>';
        }

        return $tags;
    }
}
