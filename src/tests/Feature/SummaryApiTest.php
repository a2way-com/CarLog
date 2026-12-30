<?php

use App\Models\Car;

it('computes the summary across entries and the current year for a car', function () {
    $year = (int) now()->format('Y');
    $car = Car::query()->create(['name' => 'Blue hatchback']);

    $payloads = [
        ['kind' => 'refuel', 'date' => "{$year}-01-05", 'odometer' => 10000, 'litres' => 40, 'cost' => 10000],
        ['kind' => 'refuel', 'date' => "{$year}-02-05", 'odometer' => 10500, 'litres' => 35, 'cost' => 9000],
        ['kind' => 'service', 'date' => "{$year}-02-10", 'odometer' => 10500, 'cost' => 5000],
        ['kind' => 'service', 'date' => ($year - 1).'-12-01', 'cost' => 7000],
    ];

    foreach ($payloads as $payload) {
        $this->postJson('/api/entries', array_merge(['car_id' => $car->id], $payload))->assertCreated();
    }

    $this->getJson("/api/summary?car_id={$car->id}")
        ->assertOk()
        ->assertExactJson(['summary' => [
            'latest_odometer' => 10500,
            'avg_km_per_litre' => 14.3,
            'total_spent' => 31000,
            'spent_this_year' => 24000,
        ]]);
});

it('scopes the summary to the selected car', function () {
    $year = (int) now()->format('Y');
    $first = Car::query()->create(['name' => 'Blue hatchback']);
    $second = Car::query()->create(['name' => 'Weekend car']);

    $this->postJson('/api/entries', [
        'car_id' => $first->id, 'kind' => 'refuel', 'date' => "{$year}-01-05",
        'odometer' => 10000, 'litres' => 40, 'cost' => 5000,
    ])->assertCreated();

    $this->postJson('/api/entries', [
        'car_id' => $second->id, 'kind' => 'service', 'date' => "{$year}-02-05",
        'odometer' => 2000, 'cost' => 15,
    ])->assertCreated();

    $this->getJson("/api/summary?car_id={$first->id}")
        ->assertOk()
        ->assertExactJson(['summary' => [
            'latest_odometer' => 10000,
            'avg_km_per_litre' => null,
            'total_spent' => 5000,
            'spent_this_year' => 5000,
        ]]);

    $this->getJson("/api/summary?car_id={$second->id}")
        ->assertOk()
        ->assertExactJson(['summary' => [
            'latest_odometer' => 2000,
            'avg_km_per_litre' => null,
            'total_spent' => 15,
            'spent_this_year' => 15,
        ]]);
});
