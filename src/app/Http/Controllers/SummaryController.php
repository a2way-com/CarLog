<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarQueryRequest;
use App\Models\Entry;
use App\Support\LogSummary;
use Illuminate\Http\JsonResponse;

final class SummaryController extends Controller
{
    public function __invoke(CarQueryRequest $request): JsonResponse
    {
        $entries = Entry::query()
            ->where('car_id', (int) $request->validated('car_id'))
            ->get();

        return response()->json([
            'summary' => LogSummary::summarize($entries),
        ]);
    }
}
