<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

/**
 * Bildet aus einem Titel den Dateinamen, unter dem ein Rezept oder eine Seite gespeichert wird.
 */
final class Slugger
{
    public function slug(string $title): string
    {
        $asciiTitle = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($title));
        $slug = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $asciiTitle === false ? $title : $asciiTitle));
        $slug = trim($slug, '-');

        if ($slug === '') {
            throw new InvalidArgumentException('Aus dem Titel lässt sich kein Dateiname bilden.');
        }

        return $slug;
    }
}
