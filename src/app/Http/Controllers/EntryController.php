<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntryListRequest;
use App\Http\Requests\EntryRequest;
use App\Models\Entry;
use App\Support\LogSummary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class EntryController extends Controller
{
    private const DEFAULT_PER_PAGE = 20;

    public function index(EntryListRequest $request): JsonResponse
    {
        $carId = (int) $request->validated('car_id');
        $kind = $request->validated('kind');
        $perPage = (int) ($request->validated('per_page') ?? self::DEFAULT_PER_PAGE);
        $page = (int) ($request->validated('page') ?? 1);

        $query = Entry::query()->where('car_id', $carId);

        if ($kind !== null) {
            $query->where('kind', $kind);
        }

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        $entries = $query
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->forPage($page, $perPage)
            ->get();

        // Economy is calculated against the car's whole refuel history, so a
        // page of entries does not change the interval values it displays.
        $refuels = Entry::query()
            ->where('car_id', $carId)
            ->where('kind', Entry::KIND_REFUEL)
            ->get();

        $economy = LogSummary::fuelEconomyByEntry($refuels);

        $payload = $entries
            ->map(fn (Entry $entry): array => [
                ...$entry->payload(),
                'km_per_litre' => $economy[$entry->id] ?? null,
            ])
            ->values();

        return response()->json([
            'entries' => $payload,
            'meta' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'has_more' => $page < $lastPage,
            ],
        ]);
    }

    public function store(EntryRequest $request): JsonResponse
    {
        $entry = Entry::query()->create([
            ...$this->attributes($request->validated()),
            'car_id' => (int) $request->validated('car_id'),
        ]);

        return response()->json(['entry' => $entry->payload()], 201);
    }

    public function update(EntryRequest $request, Entry $entry): JsonResponse
    {
        $entry->update($this->attributes($request->validated()));

        return response()->json(['entry' => $entry->payload()]);
    }

    public function destroy(Entry $entry): Response
    {
        $entry->delete();

        return response()->noContent();
    }

    /**
     * Keep only the fields that belong to the entry's kind.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated): array
    {
        $kind = $validated['kind'];

        $attributes = [
            'kind' => $kind,
            'date' => $validated['date'],
            'odometer' => null,
            'litres' => null,
            'cost' => null,
            'full_tank' => null,
            'pressure' => null,
            'note' => (string) ($validated['note'] ?? ''),
        ];

        if ($kind === Entry::KIND_REFUEL) {
            $attributes['odometer'] = (int) $validated['odometer'];
            $attributes['litres'] = (float) $validated['litres'];
            $attributes['cost'] = (float) $validated['cost'];
            $attributes['full_tank'] = (bool) ($validated['full_tank'] ?? true);
        }

        if (in_array($kind, [Entry::KIND_SERVICE, Entry::KIND_TYRE_CHANGE], true)) {
            $attributes['odometer'] = isset($validated['odometer']) ? (int) $validated['odometer'] : null;
            $attributes['cost'] = isset($validated['cost']) ? (float) $validated['cost'] : null;
        }

        if ($kind === Entry::KIND_TYRE_INFLATE) {
            $attributes['pressure'] = isset($validated['pressure']) ? (float) $validated['pressure'] : null;
        }

        return $attributes;
    }
}
