<?php

use App\Models\Car;
use App\Models\Entry;

it('starts with one default car', function () {
    $this->getJson('/api/cars')
        ->assertOk()
        ->assertExactJson(['cars' => [
            ['id' => 1, 'name' => 'My car'],
        ]]);
});

it('adds a car, trims its name and lists every car in order', function () {
    $this->getJson('/api/cars')->assertOk();

    $this->postJson('/api/cars', ['name' => '  Blue hatchback  '])
        ->assertCreated()
        ->assertExactJson(['car' => [
            'id' => 2,
            'name' => 'Blue hatchback',
        ]]);

    $this->getJson('/api/cars')
        ->assertOk()
        ->assertExactJson(['cars' => [
            ['id' => 1, 'name' => 'My car'],
            ['id' => 2, 'name' => 'Blue hatchback'],
        ]]);
});

it('lists only the cars that exist without adding another default', function () {
    Car::query()->create(['name' => 'Blue hatchback']);

    $this->getJson('/api/cars')
        ->assertOk()
        ->assertExactJson(['cars' => [
            ['id' => 1, 'name' => 'Blue hatchback'],
        ]]);
});

it('renames a car, trims the name and persists it', function () {
    $car = Car::query()->create(['name' => 'Blue hatchback']);

    $this->putJson("/api/cars/{$car->id}", ['name' => '  Family car  '])
        ->assertOk()
        ->assertExactJson(['car' => [
            'id' => $car->id,
            'name' => 'Family car',
        ]]);

    $this->getJson('/api/cars')
        ->assertOk()
        ->assertJsonPath('cars.0.name', 'Family car');

    expect($car->fresh()->name)->toBe('Family car');
});

it('keeps a renamed car on its own existing entries', function () {
    $car = Car::query()->create(['name' => 'Blue hatchback']);
    $other = Car::query()->create(['name' => 'Weekend car']);

    $entryId = $this->postJson('/api/entries', [
        'car_id' => $car->id,
        'kind' => 'tyre_inflate',
        'date' => '2026-12-30',
        'pressure' => 30,
    ])->assertCreated()->json('entry.id');

    expect(Entry::query()->findOrFail($entryId)->car_id)->toBe($car->id);

    $this->putJson("/api/cars/{$car->id}", ['name' => 'Family car'])->assertOk();

    $this->getJson("/api/entries?car_id={$car->id}")
        ->assertOk()
        ->assertJsonPath('entries.0.car_id', $car->id)
        ->assertJsonPath('entries.0.kind', 'tyre_inflate');

    $this->getJson("/api/entries?car_id={$other->id}")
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

    expect(Entry::query()->findOrFail($entryId)->car->name)->toBe('Family car');
});

it('validates the car name when adding and renaming', function (array $payload, array $fields) {
    $car = Car::query()->create(['name' => 'Blue hatchback']);

    $this->postJson('/api/cars', $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors($fields);

    $this->putJson("/api/cars/{$car->id}", $payload)
        ->assertStatus(422)
        ->assertJsonValidationErrors($fields);
})->with([
    'missing name' => [[], ['name']],
    'blank name' => [['name' => '   '], ['name']],
    'too long' => [['name' => str_repeat('a', 61)], ['name']],
]);

it('uses friendly car name messages', function () {
    $car = Car::query()->create(['name' => 'Blue hatchback']);

    $this->postJson('/api/cars', [])
        ->assertStatus(422)
        ->assertJsonPath('errors.name.0', 'Enter a name for the car.');

    $this->putJson("/api/cars/{$car->id}", ['name' => str_repeat('a', 61)])
        ->assertStatus(422)
        ->assertJsonPath('errors.name.0', 'Keep the car name under 60 characters.');
});

it('answers 404 when renaming a missing car', function () {
    $this->putJson('/api/cars/999999', ['name' => 'Missing'])
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
