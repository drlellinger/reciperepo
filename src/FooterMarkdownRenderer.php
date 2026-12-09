<?php
declare(strict_types=1);

namespace Recipe;

final class FooterMarkdownRenderer
{
    private const LINK_PATTERN = '/\[([^\]]+)\]\(([^)\s]+)\)/u';
    private const SINGLE_LINK_PATTERN = '/\A\[[^\]]+\]\([^\)\s]+\)\z/u';
    private const SAFE_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    public function __construct(private readonly Html $html = new Html())
    {
    }

    /**
     * Gibt Text escaped aus und wandelt darin enthaltene Markdown-Links mit sicherem Ziel in Links um.
     */
    public function render(string $markdown): string
    {
        preg_match_all(self::LINK_PATTERN, $markdown, $matches, PREG_OFFSET_CAPTURE);

        $html = '';
        $offset = 0;
        foreach ($matches[0] as $index => [$match, $matchOffset]) {
            $html .= $this->html->escape(substr($markdown, $offset, $matchOffset - $offset));
            $html .= $this->renderLink($match, $matches[1][$index][0], $matches[2][$index][0]);
            $offset = $matchOffset + strlen($match);
        }

        return $html . $this->html->escape(substr($markdown, $offset));
    }

    /**
     * Ein Link-Eintrag der Konfiguration ist entweder ein Markdown-Link mit eigenem Text
     * oder eine reine URL, die dann den Standardtext erhält.
     */
    public function renderLinkSetting(string $value, string $defaultLabel): string
    {
        $value = trim($value);
        $isMarkdownLink = preg_match(self::SINGLE_LINK_PATTERN, $value) === 1;
        if (!$isMarkdownLink && $this->isSafeUrl($value)) {
            return $this->link($value, $defaultLabel);
        }

        return $this->render($value);
    }

    private function renderLink(string $markdown, string $label, string $url): string
    {
        return $this->isSafeUrl($url) ? $this->link($url, $label) : $this->html->escape($markdown);
    }

    private function link(string $url, string $label): string
    {
        return '<a href="' . $this->html->escape($url) . '">' . $this->html->escape($label) . '</a>';
    }

    private function isSafeUrl(string $url): bool
    {
        if ($url === '' || preg_match('/[\x00-\x20\\\\]/', $url) === 1 || str_starts_with($url, '//')) {
            return false;
        }

        if (preg_match('/\A([a-z][a-z0-9+.-]*):/i', $url, $matches) === 1) {
            return in_array(strtolower($matches[1]), self::SAFE_SCHEMES, true);
        }

        return true;
    }
}
