<?php
declare(strict_types=1);

namespace Recipe;

use ErrorException;
use GdImage;

/**
 * Liest die EXIF-Orientierung eines JPEGs und richtet das Bild danach aus, damit es auch
 * ohne EXIF-Daten (nach dem Entfernen der Metadaten oder im PDF) richtig herum steht.
 */
final class JpegOrientation
{
    /** Drehung gegen den Uhrzeigersinn, wie imagerotate sie erwartet. */
    private const ROTATIONS = [3 => 180, 5 => 270, 6 => 270, 7 => 90, 8 => 90];

    /** Spiegelung nach der Drehung. Bei 5 und 7 ergibt erst diese Reihenfolge die richtige Lage. */
    private const FLIPS = [2 => IMG_FLIP_HORIZONTAL, 4 => IMG_FLIP_VERTICAL, 5 => IMG_FLIP_HORIZONTAL, 7 => IMG_FLIP_HORIZONTAL];

    public function __construct(private readonly PhpWarnings $warnings = new PhpWarnings())
    {
    }

    /**
     * @return int 1 bis 8; 1 (unverändert), wenn keine gültige Angabe gelesen werden kann
     */
    public function read(string $jpegBytes): int
    {
        $stream = fopen('php://memory', 'r+b');
        if ($stream === false) {
            return 1;
        }

        try {
            fwrite($stream, $jpegBytes);
            rewind($stream);
            $metadata = $this->warnings->capture(static fn (): array|false => exif_read_data($stream, 'IFD0', true));
        } catch (ErrorException) {
            return 1;
        } finally {
            fclose($stream);
        }

        $orientation = (int) ($metadata['IFD0']['Orientation'] ?? $metadata['Orientation'] ?? 1);

        return $orientation >= 1 && $orientation <= 8 ? $orientation : 1;
    }

    /**
     * Liefert das ausgerichtete Bild oder null, wenn GD es nicht drehen oder spiegeln konnte.
     */
    public function apply(GdImage $image, int $orientation): ?GdImage
    {
        $rotation = self::ROTATIONS[$orientation] ?? 0;
        $oriented = $rotation === 0
            ? $image
            : imagerotate($image, $rotation, imagecolorallocate($image, 255, 255, 255) ?: 0);
        if ($oriented === false) {
            return null;
        }

        $flip = self::FLIPS[$orientation] ?? null;
        if ($flip !== null && !imageflip($oriented, $flip)) {
            return null;
        }

        return $oriented;
    }
}
