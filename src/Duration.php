<?php
declare(strict_types=1);

namespace Recipe;

/**
 * Eine Zeitangabe in Minuten, wie sie in Rezeptblöcken als duration oder waiting steht.
 */
final class Duration
{
    public function __construct(private readonly int $minutes)
    {
    }

    /**
     * Bis 120 Minuten in Minuten, darüber in Stunden und Minuten, z. B. "2 h 5 min".
     */
    public function format(): string
    {
        if ($this->minutes <= 120) {
            return $this->minutes . ' min';
        }

        $hours = intdiv($this->minutes, 60);
        $minutes = $this->minutes % 60;

        return $minutes === 0 ? $hours . ' h' : $hours . ' h ' . $minutes . ' min';
    }
}
