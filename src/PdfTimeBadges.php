<?php
declare(strict_types=1);

namespace Recipe;

/**
 * Zeitangaben als Plaketten für das PDF, je Block und als Summe für das ganze Rezept.
 */
final class PdfTimeBadges
{
    private const DURATION_ICON = '<svg class="duration-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="8" fill="#194b38"/><path d="M12 13V8m0 5 3 2M9 3h6M12 3v2" fill="none" stroke="#fff" stroke-linecap="round" stroke-width="2"/></svg>';

    public function __construct(private readonly Html $html = new Html())
    {
    }

    public function forBlock(array $block): string
    {
        $badges = $this->duration($block['duration'] ?? 0, '') . $this->waiting($block['waiting'] ?? 0, 'Wartezeit: ');

        return $badges === '' ? '' : '<div class="recipe-times">' . $badges . '</div>';
    }

    public function forRecipe(array $recipe): string
    {
        $times = new RecipeTimes($recipe);
        $badges = $this->duration($times->totalDuration(), 'Gesamtdauer: circa ')
            . $this->waiting($times->totalWaiting(), 'Gesamtwartezeit: ');

        return $badges === '' ? '' : '<div class="recipe-summary-times">' . $badges . '</div>';
    }

    private function duration(int $minutes, string $label): string
    {
        return $minutes > 0
            ? '<span class="recipe-duration">' . self::DURATION_ICON . ' ' . $label . $this->format($minutes) . '</span>'
            : '';
    }

    private function waiting(int $minutes, string $label): string
    {
        return $minutes > 0 ? '<span class="recipe-waiting">' . $label . $this->format($minutes) . '</span>' : '';
    }

    private function format(int $minutes): string
    {
        return $this->html->escape(str_replace(' min', ' Min.', (new Duration($minutes))->format()));
    }
}
