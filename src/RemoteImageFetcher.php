<?php
declare(strict_types=1);

namespace Recipe;

use CurlHandle;

/**
 * Lädt externe Bilder für das PDF. Abgerufen werden nur öffentliche HTTP(S)-Adressen auf dem
 * Standardport, damit sich über Rezept-URLs keine internen Dienste ansprechen lassen.
 * Ein Objekt gehört zu genau einem Dokument und begrenzt dessen Anzahl an Abrufen.
 */
final class RemoteImageFetcher
{
    private const MAX_BYTES = 8388608;

    public function __construct(private int $remainingDownloads = 6)
    {
    }

    public function fetch(string $url): ?string
    {
        if (!function_exists('curl_init') || $this->remainingDownloads <= 0) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts) || !$this->isAllowedUrl($parts)) {
            return null;
        }

        $host = strtolower($parts['host']);
        $address = $this->publicAddress($host);
        if ($address === null) {
            return null;
        }

        $this->remainingDownloads--;
        $port = strtolower($parts['scheme']) === 'https' ? 443 : 80;

        return $this->download($url, $host . ':' . $port . ':' . $address);
    }

    private function isAllowedUrl(array $parts): bool
    {
        $scheme = strtolower($parts['scheme'] ?? '');
        if (!in_array($scheme, ['http', 'https'], true) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $defaultPort = $scheme === 'https' ? 443 : 80;

        return (int) ($parts['port'] ?? $defaultPort) === $defaultPort
            && filter_var(strtolower($parts['host']), FILTER_VALIDATE_IP) === false;
    }

    /**
     * Liefert die erste Adresse des Hosts, aber nur, wenn keine seiner Adressen privat oder reserviert ist.
     */
    private function publicAddress(string $host): ?string
    {
        $addresses = gethostbynamel($host);
        if (!is_array($addresses) || $addresses === []) {
            return null;
        }

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return null;
            }
        }

        return $addresses[0];
    }

    /**
     * Die geprüfte Adresse wird per CURLOPT_RESOLVE fest vorgegeben, damit curl den Host nicht
     * erneut (und womöglich anders) auflöst.
     */
    private function download(string $url, string $resolvedAddress): ?string
    {
        $curl = curl_init($url);
        if ($curl === false) {
            return null;
        }

        $imageBytes = '';
        curl_setopt_array($curl, [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROXY => '',
            CURLOPT_RESOLVE => [$resolvedAddress],
            CURLOPT_USERAGENT => 'RecipeCollection-PDF/1.0',
            // Bricht ab, sobald die Antwort kein Erfolg ist oder zu groß wird.
            CURLOPT_WRITEFUNCTION => static function (CurlHandle $handle, string $chunk) use (&$imageBytes): int {
                if (curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200
                    || strlen($imageBytes) + strlen($chunk) > self::MAX_BYTES) {
                    return 0;
                }
                $imageBytes .= $chunk;

                return strlen($chunk);
            },
        ]);
        $result = curl_exec($curl);
        $responseCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        return $result !== false && $responseCode === 200 && $imageBytes !== '' ? $imageBytes : null;
    }
}
