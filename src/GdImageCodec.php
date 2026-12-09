<?php
declare(strict_types=1);

namespace Recipe;

use ErrorException;
use GdImage;

final class GdImageCodec
{
    public function __construct(private readonly PhpWarnings $warnings = new PhpWarnings())
    {
    }

    /**
     * Liefert null für Daten, die GD nicht als Bild lesen kann.
     */
    public function decode(string $imageBytes): ?GdImage
    {
        if ($imageBytes === '') {
            return null;
        }

        try {
            $image = $this->warnings->capture(static fn (): GdImage|false => imagecreatefromstring($imageBytes));
        } catch (ErrorException) {
            return null;
        }

        return $image instanceof GdImage ? $image : null;
    }

    public function encodeJpeg(GdImage $image, int $quality = 90): ?string
    {
        ob_start();
        $encoded = imagejpeg($image, null, $quality);
        $imageBytes = ob_get_clean();

        return $encoded && is_string($imageBytes) ? $imageBytes : null;
    }
}
