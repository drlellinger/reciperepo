<?php
declare(strict_types=1);

/**
 * JPEG mit 20 × 30 Pixeln, roter Ecke oben links und der angegebenen EXIF-Orientierung.
 */
function markedJpegWithOrientation(int $orientation): string
{
    $image = imagecreatetruecolor(20, 30);
    imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
    imagefilledrectangle($image, 0, 0, 9, 9, imagecolorallocate($image, 255, 0, 0));
    ob_start();
    imagejpeg($image, null, 95);
    $jpegBytes = ob_get_clean();
    $exifPayload = "Exif\0\0II*\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0" . chr($orientation) . "\0\0\0\0\0\0\0";

    return substr($jpegBytes, 0, 2) . "\xFF\xE1" . pack('n', strlen($exifPayload) + 2) . $exifPayload . substr($jpegBytes, 2);
}

function isRedAt(GdImage $image, int $x, int $y): bool
{
    $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));

    return $color['red'] > 200 && $color['green'] < 80;
}

function runRepositoryTests(): void
{
    $directory = sys_get_temp_dir() . '/recipe-tests-' . bin2hex(random_bytes(6));
    try {
        $repository = new Recipe\RecipeRepository($directory);
        $imageRepository = new Recipe\ImageRepository($directory);
        $temporaryImage = tempnam(sys_get_temp_dir(), 'recipe-image-test-');
        file_put_contents($temporaryImage, base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=', true));
        $imageUrl = $imageRepository->save($temporaryImage);
        $localPdfBlocks = renderPdfBlocks([
            ['type' => 'image', 'url' => '/' . basename($temporaryImage), 'alt' => 'Testbild'],
        ], sys_get_temp_dir());
        check(str_contains($localPdfBlocks, 'src="file://' . realpath($temporaryImage) . '"'), 'Lokale Rezeptbilder erhalten eine explizite file-URL für Dompdf.');
        $temporarySvg = tempnam(sys_get_temp_dir(), 'recipe-logo-test-');
        file_put_contents($temporarySvg, '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><script>alert(1)</script><path d="M0 0h10v10z" fill="#28664e"/></svg>');
        $svgPdfBlocks = renderPdfBlocks([
            ['type' => 'image', 'url' => '/' . basename($temporarySvg), 'alt' => 'Logo'],
        ], sys_get_temp_dir());
        check(str_contains($svgPdfBlocks, 'data:image/svg+xml;base64,'), 'SVG-Logos werden als eingebettete Grafik übernommen.');
        $svgSource = preg_match('/src="data:image\/svg\+xml;base64,([^"]+)"/', $svgPdfBlocks, $svgMatch) === 1
            ? base64_decode($svgMatch[1], true)
            : false;
        check(is_string($svgSource) && !str_contains($svgSource, '<script') && str_contains($svgSource, '<path'), 'SVG-Logos behalten Grafikpfade, aber keine Skripte.');
        $embeddedLogoBlocks = renderPdfBlocks([
            ['type' => 'image', 'url' => '/assets/logo.svg', 'alt' => 'Logo'],
        ], dirname(__DIR__) . '/public');
        $embeddedLogoSource = preg_match('/src="data:image\/svg\+xml;base64,([^"]+)"/', $embeddedLogoBlocks, $embeddedLogoMatch) === 1
            ? base64_decode($embeddedLogoMatch[1], true)
            : false;
        check(is_string($embeddedLogoSource) && str_contains($embeddedLogoSource, '<image') && str_contains($embeddedLogoSource, 'data:image/png;base64,'), 'SVG-Logos mit eingebettetem Rasterbild bleiben im PDF erhalten.');
        unlink($temporarySvg);

        $jpegImage = imagecreatetruecolor(2, 3);
        ob_start();
        imagejpeg($jpegImage);
        $jpegBytes = ob_get_clean();
        imagedestroy($jpegImage);
        $exifPayload = "Exif\0\0II*\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\0\0\0\0";
        $jpegBytes = substr($jpegBytes, 0, 2) . "\xFF\xE1" . pack('n', strlen($exifPayload) + 2) . $exifPayload . substr($jpegBytes, 2);
        $temporaryJpeg = tempnam(sys_get_temp_dir(), 'recipe-orientation-test-');
        file_put_contents($temporaryJpeg, $jpegBytes);
        $orientedPdfBlocks = renderPdfBlocks([
            ['type' => 'image', 'url' => '/' . basename($temporaryJpeg), 'alt' => 'Hochkantbild'],
        ], sys_get_temp_dir());
        $orientedImageBytes = preg_match('/src="data:image\/jpeg;base64,([^"]+)"/', $orientedPdfBlocks, $jpegMatch) === 1
            ? base64_decode($jpegMatch[1], true)
            : false;
        $orientedDimensions = is_string($orientedImageBytes) ? getimagesizefromstring($orientedImageBytes) : false;
        check(is_array($orientedDimensions) && $orientedDimensions[0] === 3 && $orientedDimensions[1] === 2, 'JPEGs mit EXIF-Hochkantorientierung werden vor dem PDF gedreht.');
        unlink($temporaryJpeg);
        unlink($temporaryImage);
        check((bool) preg_match('~\A/uploads/images/[a-f0-9]{32}\.gif\z~', $imageUrl), 'Bild erhält eine öffentliche URL mit zufälligem Dateinamen.');
        check(count($imageRepository->all()) === 1, 'Hochgeladenes Bild erscheint in der Bildliste.');

        $jpegImage = imagecreatetruecolor(2, 3);
        ob_start();
        imagejpeg($jpegImage);
        $jpegBytes = ob_get_clean();
        imagedestroy($jpegImage);
        $exifPayload = "Exif\0\0II*\0\x08\0\0\0\x01\0\x12\x01\x03\0\x01\0\0\0\x06\0\0\0\0\0\0\0";
        $jpegWithExif = substr($jpegBytes, 0, 2) . "\xFF\xE1" . pack('n', strlen($exifPayload) + 2) . $exifPayload . substr($jpegBytes, 2);
        $temporaryJpeg = tempnam(sys_get_temp_dir(), 'recipe-upload-exif-');
        file_put_contents($temporaryJpeg, $jpegWithExif);
        $sanitizedJpegUrl = $imageRepository->save($temporaryJpeg);
        $sanitizedJpegPath = $directory . '/' . basename($sanitizedJpegUrl);
        $sanitizedJpegDimensions = getimagesize($sanitizedJpegPath);
        check(is_array($sanitizedJpegDimensions) && $sanitizedJpegDimensions[0] === 3 && $sanitizedJpegDimensions[1] === 2, 'JPEG-Ausrichtung wird vor dem Entfernen der EXIF-Daten korrigiert.');
        $sanitizedExif = @exif_read_data($sanitizedJpegPath, null, true);
        check(!is_array($sanitizedExif) || !isset($sanitizedExif['EXIF']), 'Hochgeladene JPEGs enthalten keine EXIF-Metadaten mehr.');
        unlink($temporaryJpeg);

        $yaml = <<<'YAML'
version: 1
title: Zitronenreis
aliases: [Zitronen-Reis, Lemon Rice]
tags: [Beilage, Vegetarisch]
blocks:
    - type: heading
      text: Zubereitung
    - { type: text, duration: 5, waiting: 10, text: 'Mit Zitrone abschmecken.' }
    - type: table
      headers: [Zutat, Menge]
      rows:
        - [Reis, "150 g"]
YAML;
        $imageYaml = "version: 1\ntitle: Bildrezept\nblocks:\n  - type: image\n    url: {$imageUrl}\n    alt: Testbild\n";
        check((new Recipe\RecipeValidator())->parse($imageYaml)['blocks'][0]['url'] === $imageUrl, 'Öffentlicher lokaler Bildpfad ist im Rezept-YAML gültig.');
        rejects(static fn () => (new Recipe\RecipeValidator())->parse("version: 1\ntitle: Unsicher\nblocks:\n  - type: image\n    url: /uploads/images/../../index.php\n    alt: Bild\n"), 'Andere lokale Dateipfade werden nicht als Rezeptbild akzeptiert.');

        $slug = $repository->save($yaml, (new Recipe\RecipeValidator())->parse($yaml));
        check($slug === 'zitronenreis', 'Neues Rezept erhält einen stabilen Slug.');
        check($repository->find($slug)['recipe']['title'] === 'Zitronenreis', 'Gespeichertes Rezept kann geladen werden.');
        check($repository->find($slug)['modifiedAt'] > 0, 'Änderungszeit wird für die Datumssortierung bereitgestellt.');

        $replacement = str_replace('Mit Zitrone abschmecken.', 'Mit frischer Zitrone abschmecken.', $yaml);
        $repository->save($replacement, (new Recipe\RecipeValidator())->parse($replacement));
        check($repository->find($slug)['recipe']['blocks'][1]['text'] === 'Mit frischer Zitrone abschmecken.', 'Gleicher Titel ersetzt das bestehende Rezept.');
        $invalidReplacement = $replacement . "unknown: true\n";
        rejects(static fn () => (new Recipe\RecipeValidator())->parse($invalidReplacement), 'Unbekannte Rezeptfelder werden abgelehnt.');
        check($repository->find($slug)['recipe']['blocks'][1]['text'] === 'Mit frischer Zitrone abschmecken.', 'Ungültige Änderungen lassen das gespeicherte Rezept unverändert.');
        check(count($repository->all()) === 1, 'Die Sammlung listet gespeicherte Rezepte.');
        check($repository->delete($slug), 'Rezept lässt sich löschen.');
        check(!$repository->delete($slug), 'Gelöschtes Rezept kann nicht erneut gelöscht werden.');

        $imageCountBeforeDelete = count($imageRepository->all());
        $imageFilename = basename($imageUrl);
        check($imageRepository->delete($imageFilename), 'Hochgeladenes Bild lässt sich löschen.');
        check(!is_file($directory . '/' . $imageFilename), 'Die Bilddatei wird beim Löschen entfernt.');
        check(count($imageRepository->all()) === $imageCountBeforeDelete - 1, 'Gelöschtes Bild verschwindet aus der Bildliste.');
        check(!$imageRepository->delete($imageFilename), 'Gelöschtes Bild kann nicht erneut gelöscht werden.');
        rejectsAny(static fn () => $imageRepository->delete('../' . $imageFilename), 'Bildnamen mit Pfadanteilen werden beim Löschen abgelehnt.');
        rejectsAny(static fn () => $imageRepository->delete($slug . '.yaml'), 'Nur Dateien im Upload-Format lassen sich als Bild löschen.');

        // Orientierung 5 (transponiert) und 7 (quer transponiert) brauchen Drehung und Spiegelung.
        foreach ([5 => [2, 2], 7 => [27, 17]] as $orientation => [$redX, $redY]) {
            $markedJpeg = tempnam(sys_get_temp_dir(), 'recipe-orientation-');
            file_put_contents($markedJpeg, markedJpegWithOrientation($orientation));
            $uploaded = imagecreatefromjpeg($directory . '/' . basename($imageRepository->save($markedJpeg)));
            check(imagesx($uploaded) === 30 && imagesy($uploaded) === 20 && isRedAt($uploaded, $redX, $redY), "Hochgeladene JPEGs mit EXIF-Orientierung {$orientation} werden richtig gedreht und gespiegelt.");

            $markedPdfBlocks = renderPdfBlocks([['type' => 'image', 'url' => '/' . basename($markedJpeg), 'alt' => 'Bild']], sys_get_temp_dir());
            $markedPdfImage = preg_match('/src="data:image\/jpeg;base64,([^"]+)"/', $markedPdfBlocks, $markedMatch) === 1
                ? imagecreatefromstring((string) base64_decode($markedMatch[1], true))
                : false;
            check($markedPdfImage instanceof GdImage && isRedAt($markedPdfImage, $redX, $redY), "PDF-Bilder mit EXIF-Orientierung {$orientation} werden richtig gedreht und gespiegelt.");
            unlink($markedJpeg);
        }

        $usedFilename = str_repeat('a', 32) . '.jpg';
        $usage = Recipe\ImageRepository::usage([
            ['title' => 'Zitronenreis', 'image' => ['url' => 'https://example.org/uploads/images/' . $usedFilename], 'blocks' => [
                ['type' => 'image', 'url' => '/uploads/images/' . $usedFilename],
                ['type' => 'image', 'url' => 'https://upload.wikimedia.org/lemon.jpg'],
                ['type' => 'video', 'url' => '/uploads/images/' . str_repeat('b', 32) . '.jpg'],
            ]],
            ['title' => 'Linsensuppe', 'blocks' => [['type' => 'image', 'url' => '/uploads/images/' . $usedFilename . '?v=2']]],
        ]);
        check($usage === [$usedFilename => ['Zitronenreis', 'Linsensuppe']], 'Die Bildverwendung listet jedes Rezept einmal und ignoriert externe Bilder und andere Blocktypen.');
    } finally {
        foreach (glob($directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($directory)) {
            rmdir($directory);
        }
    }
}
