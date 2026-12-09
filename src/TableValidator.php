<?php
declare(strict_types=1);

namespace Recipe;

use InvalidArgumentException;

final class TableValidator
{
    public function validate(array $block, int $number): void
    {
        $headers = $block['headers'] ?? null;
        $rows = $block['rows'] ?? null;
        if (!$this->isList($headers) || $headers === [] || !$this->isList($rows)) {
            throw new InvalidArgumentException("Tabelle {$number} benötigt headers und rows als Listen.");
        }

        $this->validateHeaders($headers, $number);
        foreach ($rows as $row) {
            $this->validateRow($row, count($headers), $number);
        }
    }

    private function validateHeaders(array $headers, int $number): void
    {
        foreach ($headers as $header) {
            if (!is_string($header) || trim($header) === '') {
                throw new InvalidArgumentException("Alle Spaltenüberschriften in Tabelle {$number} müssen Text enthalten.");
            }
        }
    }

    private function validateRow(mixed $row, int $columnCount, int $number): void
    {
        if (!$this->isList($row) || count($row) !== $columnCount) {
            throw new InvalidArgumentException("Jede Zeile in Tabelle {$number} muss zu den Spalten passen.");
        }

        foreach ($row as $cell) {
            if (!is_string($cell) && !is_int($cell) && !is_float($cell)) {
                throw new InvalidArgumentException("Tabellenzellen in Tabelle {$number} müssen Text oder Zahlen sein.");
            }
        }
    }

    private function isList(mixed $value): bool
    {
        return is_array($value) && array_is_list($value);
    }
}
