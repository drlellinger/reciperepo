<?php
declare(strict_types=1);

namespace Recipe;

/**
 * Summiert die Zeitangaben aller Blöcke eines Rezepts. Wartezeiten zählen nicht zur Dauer.
 */
final class RecipeTimes
{
    public function __construct(private readonly array $recipe)
    {
    }

    public function totalDuration(): int
    {
        return $this->sum('duration');
    }

    public function totalWaiting(): int
    {
        return $this->sum('waiting');
    }

    private function sum(string $key): int
    {
        $total = 0;
        foreach ($this->recipe['blocks'] ?? [] as $block) {
            $total += $block[$key] ?? 0;
        }

        return $total;
    }
}
