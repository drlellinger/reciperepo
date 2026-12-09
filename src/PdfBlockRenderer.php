<?php
declare(strict_types=1);

namespace Recipe;

/**
 * Rendert Rezeptblöcke für das PDF: ohne Bedienelemente, Videos und Audio werden zu Links bzw. Hinweisen.
 */
final class PdfBlockRenderer
{
    public function __construct(
        private readonly PdfImageSource $images,
        private readonly Html $html = new Html(),
        private readonly InlineMarkdownRenderer $markdown = new InlineMarkdownRenderer(),
        private readonly PdfTimeBadges $times = new PdfTimeBadges(),
    ) {
    }

    public function render(array $blocks): string
    {
        $html = '';
        foreach ($blocks as $block) {
            $html .= $this->renderBlock($block);
        }

        return $html;
    }

    private function renderBlock(array $block): string
    {
        $times = $this->times->forBlock($block);

        return match ($block['type']) {
            'heading' => '<div class="recipe-section-heading"><h2>' . $this->markdown->render($block['text']) . '</h2>' . $times . '</div>',
            'text' => $this->wrap('<p class="recipe-copy">' . nl2br($this->markdown->render($block['text']), false) . '</p>', $times),
            'table' => $this->wrap($this->table($block), $times),
            'image' => $this->wrap($this->image($block), $times),
            'video', 'youtube' => $this->wrap($this->link($block['url'], $block['caption'] ?? 'Medieninhalt'), $times),
            'audio' => $this->wrap('<p class="media-note">' . $this->html->escape($block['caption'] ?? 'Medieninhalt') . '</p>', $times),
            'link' => $this->wrap($this->link($block['url'], $block['label']), $times),
            default => '',
        };
    }

    private function wrap(string $content, string $times): string
    {
        return '<div class="recipe-block"><div class="recipe-block-content">' . $content . '</div>' . $times . '</div>';
    }

    private function table(array $block): string
    {
        $html = '<table>';
        if (isset($block['caption'])) {
            $html .= '<caption>' . $this->markdown->render($block['caption']) . '</caption>';
        }

        $html .= '<thead><tr>';
        foreach ($block['headers'] as $header) {
            $html .= '<th>' . $this->markdown->render($header) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($block['rows'] as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $html .= '<td>' . $this->markdown->render((string) $cell) . '</td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table>';
    }

    /**
     * Bilder, die sich nicht laden lassen, erscheinen als Hinweis mit ihrem Alt-Text.
     */
    private function image(array $block): string
    {
        $source = $this->images->resolve($block['url']);
        $media = $source === null
            ? '<p class="media-note">' . $this->html->escape($block['alt']) . '</p>'
            : $this->imageTag($source, $block);
        $caption = isset($block['caption']) ? '<figcaption>' . $this->markdown->render($block['caption']) . '</figcaption>' : '';

        return '<figure class="recipe-media">' . $media . $caption . '</figure>';
    }

    private function imageTag(string $source, array $block): string
    {
        $ratio = $block['ratio'] ?? 'original';
        $style = in_array($ratio, ['original', 'auto'], true) ? '' : ' style="aspect-ratio: ' . $this->html->escape($ratio) . ';"';

        return '<img' . $style . ' src="' . $this->html->escape($source) . '" alt="' . $this->html->escape($block['alt']) . '">';
    }

    private function link(string $url, string $label): string
    {
        return '<p class="recipe-link"><a href="' . $this->html->escape($url) . '">' . $this->html->escape($label) . '</a></p>';
    }
}
