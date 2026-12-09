<?php
declare(strict_types=1);

namespace Recipe;

use ErrorException;

/**
 * Manche PHP-Funktionen (etwa imagecreatefromstring oder exif_read_data) melden fehlerhafte
 * Eingaben als Warnung. Hier werden solche Warnungen zu einer ErrorException, die der Aufrufer
 * gezielt behandeln kann, statt sie mit dem @-Operator zu verschlucken.
 */
final class PhpWarnings
{
    /**
     * @template T
     * @param callable(): T $operation
     * @return T
     * @throws ErrorException
     */
    public function capture(callable $operation): mixed
    {
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new ErrorException($message, 0, $severity, $file, $line);
        }, E_WARNING | E_NOTICE);

        try {
            return $operation();
        } finally {
            restore_error_handler();
        }
    }
}
