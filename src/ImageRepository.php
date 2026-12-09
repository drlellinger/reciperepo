<?php
declare(strict_types=1);

namespace Recipe;

use RuntimeException;

final class ImageRepository
{
    private const MAX_SIZE = 8388608;
    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Das Bildverzeichnis konnte nicht angelegt werden.');
        }
    }

    public function save(string $temporaryPath): string
    {
        $size = filesize($temporaryPath);
        if ($size === false || $size < 1 || $size > self::MAX_SIZE) {
            throw new RuntimeException('Bilder müssen größer als 0 Byte und höchstens 8 MB groß sein.');
        }

        $fileInfo = new \finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        if (!is_string($mimeType) || !isset(self::MIME_EXTENSIONS[$mimeType])) {
            throw new RuntimeException('Erlaubt sind JPEG-, PNG-, GIF- und WebP-Bilder.');
        }

        $imageInfo = getimagesize($temporaryPath);
        if ($imageInfo === false || ($imageInfo['mime'] ?? null) !== $mimeType) {
            throw new RuntimeException('Die hochgeladene Datei ist kein gültiges Bild.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . self::MIME_EXTENSIONS[$mimeType];
        $temporaryTarget = tempnam($this->directory, '.image-');
        if ($temporaryTarget === false) {
            throw new RuntimeException('Eine temporäre Bilddatei konnte nicht angelegt werden.');
        }

        try {
            ImageSanitizer::write($temporaryPath, $temporaryTarget, $mimeType);
            chmod($temporaryTarget, 0644);
            if (!rename($temporaryTarget, $this->directory . '/' . $filename)) {
                throw new RuntimeException('Das Bild konnte nicht veröffentlicht werden.');
            }
        } finally {
            if (is_file($temporaryTarget)) {
                unlink($temporaryTarget);
            }
        }

        return '/uploads/images/' . $filename;
    }

    public function all(): array
    {
        $images = [];
        foreach (glob($this->directory . '/*') ?: [] as $path) {
            if (!is_file($path) || !self::isUploadFilename(basename($path))) {
                continue;
            }
            $images[] = [
                'url' => '/uploads/images/' . basename($path),
                'modifiedAt' => (int) filemtime($path),
            ];
        }
        usort($images, static fn (array $left, array $right): int => $right['modifiedAt'] <=> $left['modifiedAt']);
        return $images;
    }

    /**
     * Löscht ein hochgeladenes Bild. Es werden nur Dateinamen im Upload-Format akzeptiert,
     * damit keine anderen Dateien im oder außerhalb des Verzeichnisses betroffen sein können.
     */
    public function delete(string $filename): bool
    {
        if (!self::isUploadFilename($filename)) {
            throw new RuntimeException('Ungültiger Bildname.');
        }

        $path = $this->directory . '/' . $filename;
        return is_file($path) && unlink($path);
    }

    /**
     * Ordnet jedem hochgeladenen Bild die Titel der Rezepte und Seiten zu, die es verwenden.
     *
     * @param list<array{title: string, image?: array, blocks?: list<array>}> $documents validierte Rezepte oder Seiten
     * @return array<string, list<string>> Dateiname => Titel
     */
    public static function usage(array $documents): array
    {
        $usage = [];
        foreach ($documents as $document) {
            $urls = [$document['image']['url'] ?? null];
            foreach ($document['blocks'] ?? [] as $block) {
                if (($block['type'] ?? null) === 'image') {
                    $urls[] = $block['url'] ?? null;
                }
            }

            foreach ($urls as $url) {
                $path = is_string($url) ? parse_url($url, PHP_URL_PATH) : null;
                if (!is_string($path) || !preg_match('~/uploads/images/([^/]+)\z~', $path, $match) || !self::isUploadFilename($match[1])) {
                    continue;
                }
                $usage[$match[1]] ??= [];
                if (!in_array($document['title'], $usage[$match[1]], true)) {
                    $usage[$match[1]][] = $document['title'];
                }
            }
        }

        return $usage;
    }

    private static function isUploadFilename(string $filename): bool
    {
        return preg_match('/\A[a-f0-9]{32}\.(?:jpg|png|gif|webp)\z/', $filename) === 1;
    }
}