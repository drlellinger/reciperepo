<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;
use Symfony\Component\Yaml\Parser;
use Symfony\Component\Yaml\Yaml;
use Throwable;

/**
 * Liest eine YAML-Datei mit den gemeinsamen Grenzen für Rezepte und Seiten.
 */
final class YamlReader
{
    private const MAX_BYTES = 1048576;

    public function __construct(private readonly Parser $parser = new Parser())
    {
    }

    public function read(string $contents): mixed
    {
        if ($contents === '' || strlen($contents) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Die YAML-Datei ist leer oder größer als 1 MB.');
        }

        try {
            return $this->parser->parse($contents, Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE);
        } catch (Throwable $exception) {
            throw new InvalidArgumentException('Die YAML-Datei kann nicht gelesen werden.', 0, $exception);
        }
    }
}
