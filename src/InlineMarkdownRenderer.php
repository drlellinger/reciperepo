<?php
declare(strict_types=1);

namespace Recipe;

final class InlineMarkdownRenderer
{
    private const PATTERNS = [
        '/\*\*\*([^*]+)\*\*\*/u' => '<strong><em>$1</em></strong>',
        '/___([^_]+)___/u' => '<strong><em>$1</em></strong>',
        '/\*\*([^*]+)\*\*/u' => '<strong>$1</strong>',
        '/__([^_]+)__/u' => '<strong>$1</strong>',
        '/~~([^~]+)~~/u' => '<del>$1</del>',
        '/(?<!\*)\*([^*]+)\*(?!\*)/u' => '<em>$1</em>',
        '/(?<!_)_([^_]+)_(?!_)/u' => '<em>$1</em>',
    ];

    public function __construct(private readonly Html $html = new Html())
    {
    }

    public function render(string $markdown): string
    {
        $escaped = $this->html->escape($markdown);

        return preg_replace(array_keys(self::PATTERNS), array_values(self::PATTERNS), $escaped) ?? $escaped;
    }
}
