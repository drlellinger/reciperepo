<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

/**
 * Prüft die Inhaltsblöcke von Rezepten und Seiten.
 */
final class BlockValidator
{
    private const TIME_KEYS = ['duration', 'waiting'];
    private const ALLOWED_KEYS = [
        'heading' => ['type', 'text', 'duration', 'waiting'],
        'text' => ['type', 'text', 'caption', 'duration', 'waiting'],
        'table' => ['type', 'headers', 'rows', 'caption', 'duration', 'waiting'],
        'image' => ['type', 'url', 'alt', 'caption', 'ratio', 'duration', 'waiting'],
        'video' => ['type', 'url', 'caption', 'duration', 'waiting'],
        'audio' => ['type', 'url', 'caption', 'duration', 'waiting'],
        'youtube' => ['type', 'url', 'caption', 'duration', 'waiting'],
        'link' => ['type', 'url', 'label', 'caption', 'duration', 'waiting'],
    ];

    public function __construct(
        private readonly FieldValidator $fields = new FieldValidator(),
        private readonly MediaValidator $media = new MediaValidator(),
        private readonly TableValidator $tables = new TableValidator(),
        private readonly YouTubeUrl $youtube = new YouTubeUrl(),
    ) {
    }

    public function validateRecipeBlocks(mixed $blocks): void
    {
        foreach ($this->blockList($blocks) as $index => $block) {
            $this->validateBlock($block, $index + 1);
        }
    }

    /**
     * Seiten nutzen dieselben Blöcke wie Rezepte, aber ohne Zeitangaben.
     */
    public function validatePageBlocks(mixed $blocks): void
    {
        foreach ($this->blockList($blocks) as $index => $block) {
            $number = $index + 1;
            if (is_array($block) && array_intersect(self::TIME_KEYS, array_keys($block)) !== []) {
                throw new InvalidArgumentException("Inhaltsblock {$number} enthält eine Zeitangabe; duration und waiting gibt es nur in Rezepten.");
            }
            $this->validateBlock($block, $number);
        }
    }

    private function blockList(mixed $blocks): array
    {
        if (!is_array($blocks) || !array_is_list($blocks)) {
            throw new InvalidArgumentException('blocks muss eine geordnete Liste sein.');
        }

        return $blocks;
    }

    private function validateBlock(mixed $block, int $number): void
    {
        if (!is_array($block) || !is_string($block['type'] ?? null)) {
            throw new InvalidArgumentException("Inhaltsblock {$number} benötigt einen Typ.");
        }

        $allowedKeys = self::ALLOWED_KEYS[$block['type']] ?? null;
        if ($allowedKeys === null) {
            throw new InvalidArgumentException("Inhaltsblock {$number} hat einen unbekannten Typ.");
        }

        $this->fields->assertKnownKeys($block, $allowedKeys, "Inhaltsblock {$number}");
        $this->validateContent($block, $number);

        if (isset($block['caption']) && !is_string($block['caption'])) {
            throw new InvalidArgumentException("Die Beschriftung in Inhaltsblock {$number} muss Text sein.");
        }
        $this->assertMinutes($block, 'duration', 'Die Dauer', $number);
        $this->assertMinutes($block, 'waiting', 'Die Wartezeit', $number);
    }

    private function validateContent(array $block, int $number): void
    {
        match ($block['type']) {
            'heading', 'text' => $this->requireText($block, 'text', $number),
            'table' => $this->tables->validate($block, $number),
            'image' => $this->validateImage($block, $number),
            'video', 'audio' => $this->media->assertHttpUrl($block['url'] ?? null, $number),
            'youtube' => $this->youtube->embedUrl($block['url'] ?? null, $number),
            'link' => $this->validateLink($block, $number),
        };
    }

    private function validateImage(array $block, int $number): void
    {
        $this->media->assertImageUrl($block['url'] ?? null, $number);
        $this->requireText($block, 'alt', $number);
        $this->media->assertImageRatio($block['ratio'] ?? null, $number);
    }

    private function validateLink(array $block, int $number): void
    {
        $this->media->assertHttpUrl($block['url'] ?? null, $number);
        $this->requireText($block, 'label', $number);
    }

    private function requireText(array $block, string $key, int $number): void
    {
        if (!is_string($block[$key] ?? null) || trim($block[$key]) === '') {
            throw new InvalidArgumentException("Inhaltsblock {$number} benötigt den Textwert {$key}.");
        }
    }

    private function assertMinutes(array $block, string $key, string $label, int $number): void
    {
        if (array_key_exists($key, $block) && (!is_int($block[$key]) || $block[$key] < 1)) {
            throw new InvalidArgumentException("{$label} in Inhaltsblock {$number} muss eine positive ganze Minutenzahl sein.");
        }
    }
}
