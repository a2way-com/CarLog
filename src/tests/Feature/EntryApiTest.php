<?php

use App\Models\Car;
use App\Models\Entry;

function makeCar(string $name = 'Blue hatchback'): Car
{
    return Car::query()->create(['name' => $name]);
}

it('starts with an empty log, default car, settings and zero summary', function () {
    $carId = $this->getJson('/api/cars')->assertOk()->json('cars.0.id');

    $this->getJson("/api/entries?car_id={$carId}")
        ->assertOk()
        ->assertExactJson([
            'entries' => [],
            'meta' => [
                'current_page' => 1,
                'per_page' => 20,
                'total' => 0,
                'last_page' => 1,
                'has_more' => false,
            ],
        ]);

    $this->getJson('/api/settings')
        ->assertOk()
        ->assertExactJson(['settings' => [
            'currency' => 'EUR',
            'pressure_unit' => 'psi',
        ]]);

    $this->getJson("/api/summary?car_id={$carId}")
        ->assertOk()
        ->assertExactJson(['summary' => [
            'latest_odometer' => null,
            'avg_km_per_litre' => null,
            'total_spent' => 0,
            'spent_this_year' => 0,
        ]]);
});

it('logs a refuel and computes price and full-tank defaults', function () {
    $car = makeCar();

    $response = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'refuel',
        'date' => '2026-12-29',
        'odometer' => 34210,
        'litres' => 42.3,
        'cost' => 12500.5,
        'note' => '  Fuel station on the way home  ',
    ]);

    $response->assertCreated()
        ->assertJsonPath('entry.car_id', $car->id)
        ->assertJsonPath('entry.kind', 'refuel')
        ->assertJsonPath('entry.date', '2026-12-29')
        ->assertJsonPath('entry.odometer', 34210)
        ->assertJsonPath('entry.full_tank', true)
        ->assertJsonPath('entry.note', 'Fuel station on the way home')
        ->assertJsonPath('entry.pressure', null);

    $entry = $response->json('entry');
    expect((float) $entry['litres'])->toBe(42.3)
        ->and((float) $entry['cost'])->toBe(12500.5);

    $this->assertDatabaseHas('entries', [
        'id' => $entry['id'],
        'car_id' => $car->id,
        'kind' => 'refuel',
        'full_tank' => 1,
    ]);
});

it('logs each of the four record kinds with only their own fields', function () {
    $car = makeCar();

    $service = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'service',
        'date' => '2026-12-01',
        'odometer' => 34000,
        'cost' => 25000,
        'note' => '40,000 km service',
    ])->assertCreated();

    $service->assertJsonPath('entry.kind', 'service')
        ->assertJsonPath('entry.note', '40,000 km service')
        ->assertJsonPath('entry.litres', null)
        ->assertJsonPath('entry.full_tank', null)
        ->assertJsonPath('entry.pressure', null);

    $tyreChange = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'tyre_change',
        'date' => '2026-12-10',
        'odometer' => 34100,
        'note' => 'Rotation front to back',
        'litres' => 99,
        'pressure' => 31,
    ])->assertCreated();

    $tyreChange->assertJsonPath('entry.kind', 'tyre_change')
        ->assertJsonPath('entry.cost', null)
        ->assertJsonPath('entry.litres', null)
        ->assertJsonPath('entry.pressure', null);

    $inflation = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'tyre_inflate',
        'date' => '2026-12-15',
        'pressure' => 30.5,
        'cost' => 500,
        'odometer' => 34150,
        'note' => 'Front and rear',
    ])->assertCreated();

    $inflation->assertJsonPath('entry.kind', 'tyre_inflate')
        ->assertJsonPath('entry.odometer', null)
        ->assertJsonPath('entry.cost', null)
        ->assertJsonPath('entry.note', 'Front and rear');
    expect((float) $inflation->json('entry.pressure'))->toBe(30.5);

    expect(Entry::query()->count())->toBe(3);
});

it('allows pressure to be left out of a tyre inflation record', function () {
    $car = makeCar();

    $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'tyre_inflate',
        'date' => '2026-12-15',
    ])->assertCreated()
        ->assertJsonPath('entry.pressure', null)
        ->assertJsonPath('entry.note', '');
});

it('honours a partial fill flag on refuel', function () {
    $car = makeCar();

    $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'refuel',
        'date' => '2026-12-20',
        'odometer' => 34210,
        'litres' => 10,
        'cost' => 3000,
        'full_tank' => false,
    ])->assertCreated()
        ->assertJsonPath('entry.full_tank', false);
});

it('lists entries newest first by date and then id', function () {
    $car = makeCar();

    $older = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'service', 'date' => '2026-11-01', 'note' => 'Older',
    ])->json('entry.id');

    $newer = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'tyre_inflate', 'date' => '2026-12-01',
    ])->json('entry.id');

    $newest = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'service', 'date' => '2026-12-01', 'note' => 'Newest',
    ])->json('entry.id');

    $this->getJson("/api/entries?car_id={$car->id}")
        ->assertOk()
        ->assertJsonCount(3, 'entries')
        ->assertJsonPath('entries.0.id', $newest)
        ->assertJsonPath('entries.1.id', $newer)
        ->assertJsonPath('entries.2.id', $older)
        ->assertJsonPath('meta', [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 3,
            'last_page' => 1,
            'has_more' => false,
        ]);
});

it('paginates entries newest first with a default page size of 20', function () {
    $car = makeCar();

    for ($i = 1; $i <= 25; $i++) {
        Entry::query()->create([
            'car_id' => $car->id,
            'kind' => 'service',
            'date' => sprintf('2026-01-%02d', $i),
            'note' => "Entry {$i}",
        ]);
    }

    $this->getJson("/api/entries?car_id={$car->id}")
        ->assertOk()
        ->assertJsonCount(20, 'entries')
        ->assertJsonPath('entries.0.note', 'Entry 25')
        ->assertJsonPath('entries.19.note', 'Entry 6')
        ->assertJsonPath('meta', [
            'current_page' => 1,
            'per_page' => 20,
            'total' => 25,
            'last_page' => 2,
            'has_more' => true,
        ]);

    $this->getJson("/api/entries?car_id={$car->id}&page=2")
        ->assertOk()
        ->assertJsonCount(5, 'entries')
        ->assertJsonPath('entries.0.note', 'Entry 5')
        ->assertJsonPath('entries.4.note', 'Entry 1')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.has_more', false);
});

it('filters and paginates entries by kind', function () {
    $car = makeCar();

    for ($i = 1; $i <= 12; $i++) {
        Entry::query()->create([
            'car_id' => $car->id,
            'kind' => 'refuel',
            'date' => sprintf('2026-02-%02d', $i),
            'odometer' => 1000 + $i * 100,
            'litres' => 10,
            'cost' => 20,
            'full_tank' => true,
        ]);
    }

    for ($i = 1; $i <= 13; $i++) {
        Entry::query()->create([
            'car_id' => $car->id,
            'kind' => 'service',
            'date' => sprintf('2026-02-%02d', $i),
            'note' => "Service {$i}",
        ]);
    }

    $this->getJson("/api/entries?car_id={$car->id}&kind=refuel&per_page=5&page=3")
        ->assertOk()
        ->assertJsonCount(2, 'entries')
        ->assertJsonPath('entries.0.kind', 'refuel')
        ->assertJsonPath('entries.1.kind', 'refuel')
        ->assertJsonPath('meta', [
            'current_page' => 3,
            'per_page' => 5,
            'total' => 12,
            'last_page' => 3,
            'has_more' => false,
        ]);

    $this->getJson("/api/entries?car_id={$car->id}&kind=service&per_page=10")
        ->assertOk()
        ->assertJsonCount(10, 'entries')
        ->assertJsonPath('entries.0.kind', 'service')
        ->assertJsonPath('meta.total', 13)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('meta.has_more', true);
});

it('keeps interval economy when refuels are paginated', function () {
    $car = makeCar();

    foreach ([[1000, 40], [1500, 35], [2000, 40]] as [$odometer, $litres]) {
        $this->postJson('/api/entries', [
            'car_id' => $car->id,
            'kind' => 'refuel',
            'date' => '2026-12-01',
            'odometer' => $odometer,
            'litres' => $litres,
            'cost' => 70,
        ])->assertCreated();
    }

    $this->getJson("/api/entries?car_id={$car->id}&per_page=1&page=1")
        ->assertOk()
        ->assertJsonCount(1, 'entries')
        ->assertJsonPath('entries.0.odometer', 2000)
        ->assertJsonPath('entries.0.km_per_litre', 12.5)
        ->assertJsonPath('meta.has_more', true);

    $this->getJson("/api/entries?car_id={$car->id}&per_page=1&page=2")
        ->assertOk()
        ->assertJsonPath('entries.0.odometer', 1500)
        ->assertJsonPath('entries.0.km_per_litre', 14.29);

    $this->getJson("/api/entries?car_id={$car->id}&per_page=1&page=3")
        ->assertOk()
        ->assertJsonPath('entries.0.odometer', 1000)
        ->assertJsonPath('entries.0.km_per_litre', null)
        ->assertJsonPath('meta.has_more', false);
});

it('rejects invalid list pagination and filter parameters', function (array $query, array $fields) {
    $car = makeCar();

    $this->getJson('/api/entries?'.http_build_query(array_merge(['car_id' => $car->id], $query)))
        ->assertStatus(422)
        ->assertJsonValidationErrors($fields);
})->with([
    'page zero' => [['page' => 0], ['page']],
    'page not an integer' => [['page' => 'abc'], ['page']],
    'per page zero' => [['per_page' => 0], ['per_page']],
    'per page too large' => [['per_page' => 101], ['per_page']],
    'unknown kind' => [['kind' => 'wash'], ['kind']],
]);

it('lists entries only for the requested car', function () {
    $first = makeCar('Blue hatchback');
    $second = makeCar('Weekend car');

    $firstEntry = $this->postJson('/api/entries', [
        'car_id' => $first->id,
        'kind' => 'service', 'date' => '2026-12-01', 'note' => 'First car',
    ])->json('entry.id');

    $secondEntry = $this->postJson('/api/entries', [
        'car_id' => $second->id,
        'kind' => 'tyre_inflate', 'date' => '2026-12-02', 'pressure' => 30,
    ])->json('entry.id');

    $this->getJson("/api/entries?car_id={$first->id}")
        ->assertOk()
        ->assertJsonCount(1, 'entries')
        ->assertJsonPath('entries.0.id', $firstEntry)
        ->assertJsonPath('entries.0.car_id', $first->id);

    $this->getJson("/api/entries?car_id={$second->id}")
        ->assertOk()
        ->assertJsonCount(1, 'entries')
        ->assertJsonPath('entries.0.id', $secondEntry)
        ->assertJsonPath('entries.0.car_id', $second->id);
});

it('includes interval fuel economy on refuel entries in the list', function () {
    $car = makeCar();

    $first = $this->postJson('/api/entries', [
        'car_id' => $car->id, 'kind' => 'refuel', 'date' => '2026-12-01',
        'odometer' => 1000, 'litres' => 40, 'cost' => 70,
    ])->assertCreated()->json('entry.id');

    $second = $this->postJson('/api/entries', [
        'car_id' => $car->id, 'kind' => 'refuel', 'date' => '2026-12-10',
        'odometer' => 1500, 'litres' => 35, 'cost' => 70,
    ])->assertCreated()->json('entry.id');

    $this->postJson('/api/entries', [
        'car_id' => $car->id, 'kind' => 'service', 'date' => '2026-12-15',
        'odometer' => 1500,
    ])->assertCreated();

    $this->getJson("/api/entries?car_id={$car->id}")
        ->assertOk()
        ->assertJsonCount(3, 'entries')
        ->assertJsonPath('entries.0.km_per_litre', null)
        ->assertJsonPath('entries.1.id', $second)
        ->assertJsonPath('entries.1.km_per_litre', 14.29)
        ->assertJsonPath('entries.2.id', $first)
        ->assertJsonPath('entries.2.km_per_litre', null);
});

it('requires an existing car for new entries and car-scoped reads', function () {
    $car = makeCar();

    $this->postJson('/api/entries', [
        'kind' => 'service', 'date' => '2026-12-30',
    ])->assertStatus(422)->assertJsonValidationErrors(['car_id'])
        ->assertJsonPath('errors.car_id.0', 'Choose a car.');

    $this->postJson('/api/entries', [
        'car_id' => 999999, 'kind' => 'service', 'date' => '2026-12-30',
    ])->assertStatus(422)->assertJsonValidationErrors(['car_id'])
        ->assertJsonPath('errors.car_id.0', 'That car does not exist.');

    $this->getJson('/api/entries')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['car_id']);

    $this->getJson('/api/entries?car_id=999999')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['car_id']);

    $this->getJson('/api/summary')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['car_id']);

    $this->getJson('/api/summary?car_id=999999')
        ->assertStatus(422)
        ->assertJsonValidationErrors(['car_id']);

    expect(Entry::query()->count())->toBe(0)
        ->and($car->fresh())->not->toBeNull();
});

it('updates an existing entry and clears fields that do not belong to its kind', function () {
    $car = makeCar();

    $id = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'service',
        'date' => '2026-12-01',
        'odometer' => 34000,
        'cost' => 25000,
        'note' => 'Dealer service',
    ])->json('entry.id');

    $this->putJson("/api/entries/{$id}", [
        'car_id' => $car->id,
        'kind' => 'tyre_change',
        'date' => '2026-12-02',
        'odometer' => 34100,
        'note' => 'Swapped tyres',
    ])->assertOk()
        ->assertJsonPath('entry.id', $id)
        ->assertJsonPath('entry.car_id', $car->id)
        ->assertJsonPath('entry.kind', 'tyre_change')
        ->assertJsonPath('entry.date', '2026-12-02')
        ->assertJsonPath('entry.odometer', 34100)
        ->assertJsonPath('entry.cost', null)
        ->assertJsonPath('entry.note', 'Swapped tyres');

    expect(Entry::query()->count())->toBe(1);
});

it('deletes an entry and answers 404 for missing ones', function () {
    $car = makeCar();

    $id = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'tyre_inflate', 'date' => '2026-12-15', 'pressure' => 30,
    ])->json('entry.id');

    $this->deleteJson("/api/entries/{$id}")->assertNoContent();

    $this->getJson("/api/entries?car_id={$car->id}")
        ->assertOk()
        ->assertExactJson([
            'entries' => [],
            'meta' => [
                'current_page' => 1,
                'per_page' => 20,
                'total' => 0,
                'last_page' => 1,
                'has_more' => false,
            ],
        ]);

    $this->deleteJson("/api/entries/{$id}")->assertNotFound()->assertJsonStructure(['message']);
    $this->putJson('/api/entries/999999', [
        'car_id' => $car->id, 'kind' => 'service', 'date' => '2026-12-01',
    ])->assertNotFound();
});

it('rejects invalid entries', function (array $payload, array $fields) {
    $car = makeCar();

    $this->postJson('/api/entries', array_merge(['car_id' => $car->id], $payload))
        ->assertStatus(422)
        ->assertJsonValidationErrors($fields);

    expect(Entry::query()->count())->toBe(0);
})->with([
    'empty payload' => [[], ['kind', 'date']],
    'unknown kind' => [['kind' => 'wash', 'date' => '2026-12-29'], ['kind']],
    'bad date' => [['kind' => 'service', 'date' => '29-12-2026'], ['date']],
    'impossible date' => [['kind' => 'service', 'date' => '2026-02-30'], ['date']],
    'refuel without readings' => [['kind' => 'refuel', 'date' => '2026-12-29'], ['odometer', 'litres', 'cost']],
    'refuel with zero litres' => [[
        'kind' => 'refuel', 'date' => '2026-12-29', 'odometer' => 100, 'litres' => 0, 'cost' => 100,
    ], ['litres']],
    'fractional odometer' => [[
        'kind' => 'service', 'date' => '2026-12-29', 'odometer' => 100.5,
    ], ['odometer']],
    'negative cost' => [[
        'kind' => 'service', 'date' => '2026-12-29', 'cost' => -1,
    ], ['cost']],
    'zero pressure' => [[
        'kind' => 'tyre_inflate', 'date' => '2026-12-29', 'pressure' => 0,
    ], ['pressure']],
    'overlong note' => [[
        'kind' => 'service', 'date' => '2026-12-29', 'note' => str_repeat('a', 501),
    ], ['note']],
]);

it('uses friendly messages for missing refuel readings', function () {
    $car = makeCar();

    $this->postJson('/api/entries', [
        'car_id' => $car->id, 'kind' => 'refuel', 'date' => '2026-12-29',
    ])
        ->assertStatus(422)
        ->assertJsonPath('errors.litres.0', 'Enter how many litres you filled.')
        ->assertJsonPath('errors.cost.0', 'Enter the total cost.');
});

it('links new entries to the chosen car', function () {
    $car = makeCar();

    $id = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'service',
        'date' => '2026-12-30',
        'note' => 'Dealer service',
    ])->assertCreated()
        ->assertJsonPath('entry.car_id', $car->id)
        ->json('entry.id');

    $entry = Entry::query()->findOrFail($id);

    expect($entry->car->is($car))->toBeTrue()
        ->and($car->entries()->count())->toBe(1);
});

it('updates settings and validates them', function () {
    $this->putJson('/api/settings', [
        'currency' => ' LKR ',
        'pressure_unit' => 'bar',
    ])->assertOk()
        ->assertExactJson(['settings' => [
            'currency' => 'LKR',
            'pressure_unit' => 'bar',
        ]]);

    $this->getJson('/api/settings')
        ->assertOk()
        ->assertJsonPath('settings.currency', 'LKR')
        ->assertJsonPath('settings.pressure_unit', 'bar');

    $this->putJson('/api/settings', [
        'currency' => '', 'pressure_unit' => 'atm',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['currency', 'pressure_unit']);
});

it('answers health checks', function () {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});
