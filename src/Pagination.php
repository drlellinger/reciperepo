<?php
declare(strict_types=1);

namespace Recipe;

final class Pagination
{
    /**
     * Schneidet die Einträge einer Seite aus und begrenzt die Seitenzahl auf den gültigen Bereich.
     *
     * @return array{items: array, page: int, pageCount: int, total: int, start: int, end: int}
     */
    public static function slice(array $items, int $page, int $perPage): array
    {
        $perPage = max(1, $perPage);
        $total = count($items);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pageCount);
        $offset = ($page - 1) * $perPage;

        return [
            'items' => array_slice(array_values($items), $offset, $perPage),
            'page' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
            'start' => $total === 0 ? 0 : $offset + 1,
            'end' => min($offset + $perPage, $total),
        ];
    }
}
