<?php
declare(strict_types=1);

namespace Recipe;

/**
 * Wandelt Bild-URLs eines Rezepts in Quellen um, die Dompdf ohne eigenen Netzzugriff laden kann:
 * lokale Dateien als file-URL, alles andere als geprüfte data-URI.
 */
final class PdfImageSource
{
    private const MAX_PIXELS = 40000000;
    private const RASTER_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public function __construct(
        private readonly string $publicRoot,
        private readonly RemoteImageFetcher $remote = new RemoteImageFetcher(),
        private readonly SvgSanitizer $svg = new SvgSanitizer(),
        private readonly JpegOrientation $orientation = new JpegOrientation(),
        private readonly GdImageCodec $codec = new GdImageCodec(),
    ) {
    }

    public function resolve(string $url): ?string
    {
        $localPath = $this->localPath($url);
        if ($localPath !== null) {
            return $this->localSource($localPath);
        }

        $imageBytes = $this->remote->fetch($url);

        return $imageBytes === null ? null : $this->remoteSource($imageBytes);
    }

    private function localSource(string $path): ?string
    {
        $mimeType = mime_content_type($path);
        if ($mimeType === 'image/svg+xml') {
            $svg = file_get_contents($path);
            return is_string($svg) ? $this->svg->dataUri($svg) : null;
        }

        if ($mimeType === 'image/jpeg') {
            $imageBytes = file_get_contents($path);
            $uprightBytes = is_string($imageBytes) ? $this->upright($imageBytes) : null;
            if ($uprightBytes !== null) {
                return 'data:image/jpeg;base64,' . base64_encode($uprightBytes);
            }
        }

        return 'file://' . $path;
    }

    private function remoteSource(string $imageBytes): ?string
    {
        $svgDataUri = $this->svg->dataUri($imageBytes);
        if ($svgDataUri !== null) {
            return $svgDataUri;
        }

        $imageInfo = getimagesizefromstring($imageBytes);
        $mimeType = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
        if (!in_array($mimeType, self::RASTER_TYPES, true)
            || (int) ($imageInfo[0] ?? 0) * (int) ($imageInfo[1] ?? 0) > self::MAX_PIXELS) {
            return null;
        }

        if ($mimeType === 'image/jpeg') {
            $imageBytes = $this->upright($imageBytes) ?? $imageBytes;
        }

        return 'data:' . $mimeType . ';base64,' . base64_encode($imageBytes);
    }

    /**
     * Dompdf beachtet die EXIF-Orientierung nicht. Liefert das gedrehte JPEG oder null,
     * wenn keine Drehung nötig oder möglich ist.
     */
    private function upright(string $jpegBytes): ?string
    {
        $orientation = $this->orientation->read($jpegBytes);
        if ($orientation === 1) {
            return null;
        }

        $image = $this->codec->decode($jpegBytes);
        $oriented = $image === null ? null : $this->orientation->apply($image, $orientation);

        return $oriented === null ? null : $this->codec->encodeJpeg($oriented);
    }

    /**
     * Liefert den echten Pfad einer Bilddatei unterhalb des öffentlichen Verzeichnisses oder null.
     */
    private function localPath(string $url): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        $realRoot = realpath($this->publicRoot);
        if (preg_match('~\Ahttps?://~i', $url) === 1 || !is_string($path) || $realRoot === false) {
            return null;
        }

        $realPath = realpath($realRoot . DIRECTORY_SEPARATOR . ltrim($path, '/'));
        if ($realPath === false || !str_starts_with($realPath, $realRoot . DIRECTORY_SEPARATOR) || !is_file($realPath)) {
            return null;
        }

        $mimeType = mime_content_type($realPath);

        return is_string($mimeType) && str_starts_with($mimeType, 'image/') ? $realPath : null;
    }
}
