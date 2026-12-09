<?php
declare(strict_types=1);

namespace Recipe;

use GdImage;
use RuntimeException;

/**
 * Speichert hochgeladene Bilder neu kodiert und damit ohne Metadaten wie Standortangaben.
 */
final class ImageSanitizer
{
    public function __construct(
        private readonly GdImageCodec $codec = new GdImageCodec(),
        private readonly JpegOrientation $orientation = new JpegOrientation(),
    ) {
    }

    public function write(string $sourcePath, string $targetPath, string $mimeType): void
    {
        if ($mimeType === 'image/gif') {
            $this->copy($sourcePath, $targetPath);
            return;
        }

        $imageBytes = file_get_contents($sourcePath);
        $image = is_string($imageBytes) ? $this->codec->decode($imageBytes) : null;
        if ($image === null) {
            throw new RuntimeException('Das Bild konnte nicht verarbeitet werden.');
        }

        $saved = match ($mimeType) {
            'image/jpeg' => $this->writeJpeg($this->upright($image, $imageBytes), $targetPath),
            'image/png' => imagepng($this->withAlpha($image), $targetPath, 6),
            'image/webp' => imagewebp($this->withAlpha($image), $targetPath, 90),
            default => false,
        };

        if (!$saved) {
            throw new RuntimeException('Das Bild konnte nicht ohne Metadaten gespeichert werden.');
        }
    }

    private function copy(string $sourcePath, string $targetPath): void
    {
        if (!copy($sourcePath, $targetPath)) {
            throw new RuntimeException('Das Bild konnte nicht gespeichert werden.');
        }
    }

    private function upright(GdImage $image, string $jpegBytes): GdImage
    {
        return $this->orientation->apply($image, $this->orientation->read($jpegBytes)) ?? $image;
    }

    private function withAlpha(GdImage $image): GdImage
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        return $image;
    }

    private function writeJpeg(GdImage $image, string $targetPath): bool
    {
        $jpegBytes = $this->codec->encodeJpeg($image);

        return $jpegBytes !== null && file_put_contents($targetPath, $this->removeApp1Segments($jpegBytes)) !== false;
    }

    /**
     * Entfernt EXIF- und XMP-Segmente (APP1), falls GD sie beim Kodieren übernommen hat.
     */
    private function removeApp1Segments(string $jpegBytes): string
    {
        if (!str_starts_with($jpegBytes, "\xFF\xD8")) {
            return $jpegBytes;
        }

        $result = substr($jpegBytes, 0, 2);
        $offset = 2;
        $length = strlen($jpegBytes);
        while ($offset + 3 < $length && $jpegBytes[$offset] === "\xFF") {
            $marker = ord($jpegBytes[$offset + 1]);
            if ($marker === 0xDA || $marker === 0xD9) {
                return $result . substr($jpegBytes, $offset);
            }

            $segmentLength = unpack('n', substr($jpegBytes, $offset + 2, 2))[1] ?? 0;
            $segmentEnd = $offset + 2 + $segmentLength;
            if ($segmentLength < 2 || $segmentEnd > $length) {
                return $jpegBytes;
            }
            if ($marker !== 0xE1) {
                $result .= substr($jpegBytes, $offset, $segmentEnd - $offset);
            }
            $offset = $segmentEnd;
        }

        return $jpegBytes;
    }
}
