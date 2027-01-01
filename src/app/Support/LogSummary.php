<?php

namespace App\Support;

use App\Models\Entry;
use Illuminate\Support\Collection;

/**
 * Aggregates the small set of totals shown on the home screen.
 */
final class LogSummary
{
    /**
     * @param  Collection<int, Entry>  $entries
     * @return array{latest_odometer: int|null, avg_km_per_litre: float|null, total_spent: float, spent_this_year: float}
     */
    public static function summarize(Collection $entries, ?int $year = null): array
    {
        $year ??= (int) now()->format('Y');

        $latestOdometer = null;
        $totalSpent = 0.0;
        $spentThisYear = 0.0;

        foreach ($entries as $entry) {
            if ($entry->odometer !== null && ($latestOdometer === null || $entry->odometer > $latestOdometer)) {
                $latestOdometer = $entry->odometer;
            }

            if ($entry->cost !== null) {
                $cost = (float) $entry->cost;
                $totalSpent += $cost;

                if (str_starts_with((string) $entry->date, $year.'-')) {
                    $spentThisYear += $cost;
                }
            }
        }

        return [
            'latest_odometer' => $latestOdometer,
            'avg_km_per_litre' => self::averageKmPerLitre($entries),
            'total_spent' => round($totalSpent, 2),
            'spent_this_year' => round($spentThisYear, 2),
        ];
    }

    /**
     * Full-tank-to-full-tank economy, in km/L. Partial fills roll into the next
     * full tank, and a chain only starts at the first full tank.
     *
     * @param  Collection<int, Entry>  $entries
     */
    public static function averageKmPerLitre(Collection $entries): ?float
    {
        $distance = 0;
        $litres = 0.0;

        foreach (self::intervals($entries) as $interval) {
            $distance += $interval['distance'];
            $litres += $interval['litres'];
        }

        if ($distance <= 0 || $litres <= 0) {
            return null;
        }

        return round($distance / $litres, 1);
    }

    /**
     * Economy achieved by each full tank, in km/L, keyed by the refuel that
     * started the tank. The figure becomes known when the next full tank closes
     * the interval, and partial fills roll into that closing fill. The latest
     * full tank therefore has no value until it is followed by another full refill.
     *
     * @param  Collection<int, Entry>  $entries
     * @return array<int, float>
     */
    public static function fuelEconomyByEntry(Collection $entries): array
    {
        $economy = [];

        foreach (self::intervals($entries) as $interval) {
            if ($interval['litres'] > 0 && $interval['start']->id !== null) {
                $economy[$interval['start']->id] = round($interval['distance'] / $interval['litres'], 2);
            }
        }

        return $economy;
    }

    /**
     * Completed full-tank-to-full-tank intervals in odometer order.
     *
     * @param  Collection<int, Entry>  $entries
     * @return list<array{start: Entry, end: Entry, distance: int, litres: float}>
     */
    private static function intervals(Collection $entries): array
    {
        $refuels = $entries
            ->filter(fn (Entry $entry): bool => $entry->kind === Entry::KIND_REFUEL
                && $entry->odometer !== null
                && $entry->litres !== null)
            ->sortBy([
                ['odometer', 'asc'],
                ['date', 'asc'],
                ['id', 'asc'],
            ])
            ->values();

        $intervals = [];
        $lastFullEntry = null;
        $litresSinceFull = 0.0;

        foreach ($refuels as $refuel) {
            $litresSinceFull += $refuel->litres;

            if ($refuel->full_tank !== true) {
                continue;
            }

            if ($lastFullEntry !== null && $refuel->odometer > $lastFullEntry->odometer) {
                $intervals[] = [
                    'start' => $lastFullEntry,
                    'end' => $refuel,
                    'distance' => $refuel->odometer - $lastFullEntry->odometer,
                    'litres' => $litresSinceFull,
                ];
            }

            $lastFullEntry = $refuel;
            $litresSinceFull = 0.0;
        }

        return $intervals;
    }
}
