<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

/**
 * Prüfungen, die Rezepte, Seiten und Inhaltsblöcke gemeinsam haben.
 */
final class FieldValidator
{
    public function assertKnownKeys(array $value, array $allowed, string $context): void
    {
        if (array_diff(array_keys($value), $allowed) !== []) {
            throw new InvalidArgumentException("{$context} enthält ein unbekanntes Feld.");
        }
    }

    public function assertTitle(mixed $title): void
    {
        if (!is_string($title) || trim($title) === '' || strlen($title) > 160) {
            throw new InvalidArgumentException('Der Titel muss zwischen 1 und 160 Zeichen lang sein.');
        }
    }

    public function assertOptionalSummary(array $document): void
    {
        if (array_key_exists('summary', $document) && (!is_string($document['summary']) || trim($document['summary']) === '')) {
            throw new InvalidArgumentException('summary muss ein nicht leerer Text sein.');
        }
    }
}
