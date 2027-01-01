<?php

use App\Models\Entry;
use App\Support\LogSummary;
use Illuminate\Support\Collection;

/**
 * @param  list<array<string, mixed>>  $rows
 * @return Collection<int, Entry>
 */
function entries(array $rows): Collection
{
    return collect($rows)->map(function (array $row, int $index): Entry {
        $entry = new Entry(array_merge([
            'kind' => Entry::KIND_REFUEL,
            'date' => '2026-01-01',
            'odometer' => null,
            'litres' => null,
            'cost' => null,
            'full_tank' => null,
            'pressure' => null,
            'note' => '',
        ], $row));

        // id is not fillable, so set it directly for the economy lookup.
        $entry->id = $row['id'] ?? $index + 1;

        return $entry;
    });
}

function refuel(int $odometer, float $litres, bool $full = true, array $extra = []): array
{
    return array_merge([
        'kind' => Entry::KIND_REFUEL,
        'odometer' => $odometer,
        'litres' => $litres,
        'full_tank' => $full,
    ], $extra);
}

it('measures economy from full tank to full tank', function () {
    $entries = entries([
        refuel(1000, 40),
        refuel(1500, 35),
    ]);

    expect(LogSummary::averageKmPerLitre($entries))->toBe(14.3);
});

it('rolls partial fills into the next full tank', function () {
    $entries = entries([
        refuel(1000, 40),
        refuel(1200, 10, false),
        refuel(1300, 10, false),
        refuel(1500, 25),
        refuel(2000, 40),
    ]);

    // First interval: 500 km on 10 + 10 + 25 = 45 L.
    // Second interval: 500 km on 40 L. Combined: 1000 km on 85 L.
    expect(LogSummary::averageKmPerLitre($entries))->toBe(11.8);
});

it('ignores partial fills before the first full tank', function () {
    $entries = entries([
        refuel(900, 10, false),
        refuel(1000, 40),
        refuel(1500, 35),
    ]);

    expect(LogSummary::averageKmPerLitre($entries))->toBe(14.3);
});

it('sorts refuels by odometer regardless of input order', function () {
    $entries = entries([
        refuel(1500, 35),
        refuel(1000, 40),
    ]);

    expect(LogSummary::averageKmPerLitre($entries))->toBe(14.3);
});

it('returns null without two full tanks', function () {
    expect(LogSummary::averageKmPerLitre(entries([])))->toBeNull()
        ->and(LogSummary::averageKmPerLitre(entries([refuel(1000, 40)])))->toBeNull()
        ->and(LogSummary::averageKmPerLitre(entries([
            refuel(1000, 40),
            refuel(1200, 10, false),
        ])))->toBeNull();
});

it('ignores refuels with the same odometer and non-refuel entries', function () {
    $entries = entries([
        refuel(1000, 40),
        ['kind' => Entry::KIND_SERVICE, 'odometer' => 1200, 'cost' => 500],
        refuel(1500, 35),
        refuel(1500, 20),
    ]);

    expect(LogSummary::averageKmPerLitre($entries))->toBe(14.3);
});

it('reports each full tank\'s economy, keyed by the refuel that started it', function () {
    $entries = entries([
        refuel(1000, 40),
        refuel(1500, 35),
        refuel(2000, 40),
    ]);

    expect(LogSummary::fuelEconomyByEntry($entries))->toBe([
        1 => 14.29,
        2 => 12.5,
    ]);
});

it('rolls partial fills into the next full-tank row economy', function () {
    $entries = entries([
        refuel(1000, 40),
        refuel(1200, 10, false),
        refuel(1300, 10, false),
        refuel(1500, 25),
        refuel(2000, 40),
    ]);

    expect(LogSummary::fuelEconomyByEntry($entries))->toBe([
        1 => 11.11,
        4 => 12.5,
    ]);
});

it('omits rows without a completed full-tank interval', function () {
    $entries = entries([
        refuel(1000, 40),
        ['kind' => Entry::KIND_SERVICE, 'odometer' => 1200, 'cost' => 500],
        refuel(1300, 10, false),
    ]);

    expect(LogSummary::fuelEconomyByEntry($entries))->toBe([]);
});

it('summarizes totals, the current year and the latest odometer', function () {
    $entries = entries([
        refuel(1000, 40, true, ['date' => '2025-12-20', 'cost' => 8000]),
        refuel(1500, 35, true, ['date' => '2026-01-10', 'cost' => 9000]),
        ['kind' => Entry::KIND_SERVICE, 'date' => '2026-03-01', 'odometer' => 2000, 'cost' => 25000.25],
        ['kind' => Entry::KIND_TYRE_CHANGE, 'date' => '2026-04-01', 'odometer' => 1900, 'cost' => null],
        ['kind' => Entry::KIND_TYRE_INFLATE, 'date' => '2026-05-01', 'pressure' => 30],
    ]);

    expect(LogSummary::summarize($entries, 2026))->toBe([
        'latest_odometer' => 2000,
        'avg_km_per_litre' => 14.3,
        'total_spent' => 42000.25,
        'spent_this_year' => 34000.25,
    ]);
});

it('reports no odometer or spending when there are no entries', function () {
    expect(LogSummary::summarize(entries([]), 2026))->toBe([
        'latest_odometer' => null,
        'avg_km_per_litre' => null,
        'total_spent' => 0.0,
        'spent_this_year' => 0.0,
    ]);
});
