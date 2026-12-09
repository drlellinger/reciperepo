<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

final class YouTubeUrl
{
    private const YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com'];
    private const VIDEO_ID_PATTERN = '/\A[A-Za-z0-9_-]{11}\z/';

    /**
     * Wandelt eine YouTube-URL in die datensparsame Embed-URL um. Die Nummer bezeichnet
     * den Inhaltsblock für die Fehlermeldung, 0 steht für eine Meldung ohne Blockbezug.
     */
    public function embedUrl(mixed $url, int $number = 0): string
    {
        if (!is_string($url)) {
            throw new InvalidArgumentException($number > 0
                ? "Inhaltsblock {$number} benötigt eine YouTube-URL."
                : 'Der YouTube-Block benötigt eine URL.');
        }

        $videoId = $this->videoId($url);
        if ($videoId === null || preg_match(self::VIDEO_ID_PATTERN, $videoId) !== 1) {
            throw new InvalidArgumentException($number > 0
                ? "Inhaltsblock {$number} benötigt eine gültige YouTube-URL."
                : 'Der YouTube-Block benötigt eine gültige YouTube-URL.');
        }

        return 'https://www.youtube-nocookie.com/embed/' . $videoId;
    }

    private function videoId(string $url): ?string
    {
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if (in_array($host, self::YOUTUBE_HOSTS, true)) {
            return $this->youtubeComVideoId($path, (string) ($parts['query'] ?? ''));
        }

        if ($host === 'youtu.be' && $path !== '' && !str_contains($path, '/')) {
            return $path;
        }

        return null;
    }

    /**
     * Unterstützt /watch?v=…, /embed/… und /shorts/….
     */
    private function youtubeComVideoId(string $path, string $query): ?string
    {
        if ($path === 'watch') {
            parse_str($query, $parameters);
            $videoId = $parameters['v'] ?? null;

            return is_string($videoId) ? $videoId : null;
        }

        $segments = explode('/', $path);
        if (count($segments) === 2 && in_array($segments[0], ['embed', 'shorts'], true)) {
            return $segments[1];
        }

        return null;
    }
}
