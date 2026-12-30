<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarRequest;
use App\Models\Car;
use Illuminate\Http\JsonResponse;

final class CarController extends Controller
{
    public function index(): JsonResponse
    {
        if (! Car::query()->exists()) {
            Car::query()->create(['name' => 'My car']);
        }

        $cars = Car::query()
            ->orderBy('id')
            ->get()
            ->map(fn (Car $car): array => $car->payload())
            ->values();

        return response()->json(['cars' => $cars]);
    }

    public function store(CarRequest $request): JsonResponse
    {
        $car = Car::query()->create($request->validated());

        return response()->json(['car' => $car->payload()], 201);
    }

    public function update(CarRequest $request, Car $car): JsonResponse
    {
        $car->update($request->validated());

        return response()->json(['car' => $car->payload()]);
    }
}
