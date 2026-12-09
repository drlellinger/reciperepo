<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

/**
 * Prüft Medien-URLs und Bildverhältnisse. Die Nummer bezeichnet den Inhaltsblock, 0 das Rezeptbild.
 */
final class MediaValidator
{
    private const MANAGED_IMAGE_PATTERN = '/\A\/uploads\/images\/[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/';
    private const RATIO_PATTERN = '/\A(?:\d+(?:\.\d+)?\s*\/\s*\d+(?:\.\d+)?)\z/';

    public function assertHttpUrl(mixed $url, int $number): void
    {
        if (!is_string($url)) {
            throw new InvalidArgumentException("Inhaltsblock {$number} benötigt eine URL.");
        }

        $parts = parse_url($url);
        if (!is_array($parts)
            || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            throw new InvalidArgumentException("Inhaltsblock {$number} benötigt eine sichere HTTP(S)-URL.");
        }
    }

    /**
     * Bilder dürfen zusätzlich auf eine hochgeladene Datei der Bildverwaltung zeigen.
     */
    public function assertImageUrl(mixed $url, int $number): void
    {
        if (is_string($url) && preg_match(self::MANAGED_IMAGE_PATTERN, $url) === 1) {
            return;
        }

        $this->assertHttpUrl($url, $number);
    }

    public function assertImageRatio(mixed $ratio, int $number): void
    {
        if ($ratio === null || $ratio === 'original' || $ratio === 'auto'
            || (is_string($ratio) && preg_match(self::RATIO_PATTERN, $ratio) === 1)) {
            return;
        }

        throw new InvalidArgumentException($number > 0
            ? "Das Seitenverhältnis in Inhaltsblock {$number} muss original, auto oder ein Zahlenverhältnis wie 4 / 3 sein."
            : 'Das Seitenverhältnis im Rezeptbild muss original, auto oder ein Zahlenverhältnis wie 4 / 3 sein.');
    }
}
