<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

/**
 * Eigene Inhaltsseiten wie Datenschutz, Impressum oder Hinweise zur Sammlung.
 * Sie nutzen dieselben Inhaltsblöcke wie Rezepte, aber ohne Zeitangaben und Rezept-Metadaten.
 */
final class PageValidator
{
    public const MENUS = ['header', 'footer'];

    /**
     * Erkennt eine Seiten-YAML am Feld type: page. Nicht lesbare Dateien gelten nicht als Seite,
     * damit der Rezeptimport die passende Fehlermeldung liefert.
     */
    public static function isPage(string $contents): bool
    {
        try {
            $document = RecipeValidator::parseYaml($contents);
        } catch (InvalidArgumentException) {
            return false;
        }

        return is_array($document) && ($document['type'] ?? null) === 'page';
    }

    /**
     * Liefert die Menüs, in denen eine Seite verlinkt wird. menu darf ein einzelner Wert
     * (menu: footer) oder eine Liste sein (menu: [header, footer]); ohne menu gibt es keinen Link.
     *
     * @return list<string>
     */
    public static function menus(array $page): array
    {
        if (!array_key_exists('menu', $page)) {
            return [];
        }

        $menus = is_string($page['menu']) ? [$page['menu']] : $page['menu'];
        if (!is_array($menus) || $menus === [] || !array_is_list($menus)) {
            throw new InvalidArgumentException('menu muss header, footer oder eine Liste davon sein, zum Beispiel [header, footer].');
        }
        foreach ($menus as $menu) {
            if (!in_array($menu, self::MENUS, true)) {
                throw new InvalidArgumentException('menu muss header, footer oder eine Liste davon sein, zum Beispiel [header, footer].');
            }
        }
        if (count(array_unique($menus)) !== count($menus)) {
            throw new InvalidArgumentException('menu darf jeden Wert nur einmal enthalten.');
        }

        return $menus;
    }

    public static function parse(string $contents): array
    {
        $page = RecipeValidator::parseYaml($contents);

        if (!is_array($page) || ($page['version'] ?? null) !== 1) {
            throw new InvalidArgumentException('Die Seite muss version: 1 enthalten.');
        }
        if (($page['type'] ?? null) !== 'page') {
            throw new InvalidArgumentException('Eine Seite muss type: page enthalten.');
        }
        if (array_diff(array_keys($page), ['version', 'type', 'title', 'summary', 'menu', 'blocks']) !== []) {
            throw new InvalidArgumentException('Seite enthält ein unbekanntes Feld.');
        }

        RecipeValidator::validateTitle($page['title'] ?? null);
        RecipeValidator::validateSummary($page);
        self::menus($page);
        RecipeValidator::validateBlocks($page['blocks'] ?? null, false);

        return $page;
    }
}
