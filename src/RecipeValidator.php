<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

final class RecipeValidator
{
    private const FIELDS = ['version', 'title', 'summary', 'aliases', 'tags', 'image', 'blocks'];

    public function __construct(
        private readonly YamlReader $yaml = new YamlReader(),
        private readonly FieldValidator $fields = new FieldValidator(),
        private readonly BlockValidator $blocks = new BlockValidator(),
        private readonly MediaValidator $media = new MediaValidator(),
    ) {
    }

    public function parse(string $contents): array
    {
        $recipe = $this->yaml->read($contents);

        if (!is_array($recipe) || ($recipe['version'] ?? null) !== 1) {
            throw new InvalidArgumentException('Das Rezept muss version: 1 enthalten.');
        }
        $this->fields->assertKnownKeys($recipe, self::FIELDS, 'Rezept');
        $this->fields->assertTitle($recipe['title'] ?? null);
        if (!is_array($recipe['blocks'] ?? null) || !array_is_list($recipe['blocks'])) {
            throw new InvalidArgumentException('blocks muss eine geordnete Liste sein.');
        }
        $this->fields->assertOptionalSummary($recipe);

        if (array_key_exists('aliases', $recipe)) {
            $this->validateAliases($recipe['aliases']);
        }
        if (array_key_exists('image', $recipe)) {
            $this->validateImage($recipe['image']);
        }
        if (array_key_exists('tags', $recipe)) {
            $this->validateTags($recipe['tags']);
        }

        $this->blocks->validateRecipeBlocks($recipe['blocks']);

        return $recipe;
    }

    private function validateAliases(mixed $aliases): void
    {
        if (!is_array($aliases) || !array_is_list($aliases) || $aliases === []) {
            throw new InvalidArgumentException('aliases muss eine nicht leere Liste von Textwerten sein.');
        }

        foreach ($aliases as $alias) {
            if (!$this->isTrimmedText($alias, 160)) {
                throw new InvalidArgumentException('Jeder Alternativname muss nicht leer und höchstens 160 UTF-8-Bytes lang sein.');
            }
        }
        if ($this->hasDuplicates($aliases)) {
            throw new InvalidArgumentException('Alternativnamen dürfen nicht doppelt vorkommen.');
        }
    }

    private function validateTags(mixed $tags): void
    {
        if (!is_array($tags) || !array_is_list($tags)) {
            throw new InvalidArgumentException('tags muss eine Liste von Textwerten sein.');
        }

        foreach ($tags as $tag) {
            if (!$this->isTrimmedText($tag, 80)) {
                throw new InvalidArgumentException('Jeder Tag muss nicht leer und höchstens 80 UTF-8-Bytes lang sein.');
            }
        }
        if ($this->hasDuplicates($tags)) {
            throw new InvalidArgumentException('Tags dürfen nicht doppelt vorkommen.');
        }
    }

    private function validateImage(mixed $image): void
    {
        if (!is_array($image)) {
            throw new InvalidArgumentException('image muss url und alt enthalten.');
        }

        $this->fields->assertKnownKeys($image, ['url', 'alt', 'ratio'], 'Rezeptbild');
        $this->media->assertImageUrl($image['url'] ?? null, 0);
        if (!is_string($image['alt'] ?? null) || trim($image['alt']) === '') {
            throw new InvalidArgumentException('Das Rezeptbild benötigt einen nicht leeren Alt-Text.');
        }
        $this->media->assertImageRatio($image['ratio'] ?? null, 0);
    }

    private function isTrimmedText(mixed $value, int $maxBytes): bool
    {
        return is_string($value) && $value !== '' && trim($value) === $value && strlen($value) <= $maxBytes;
    }

    /**
     * Groß- und Kleinschreibung zählt beim Vergleich nicht.
     */
    private function hasDuplicates(array $values): bool
    {
        return count(array_unique(array_map('strtolower', $values))) !== count($values);
    }
}
