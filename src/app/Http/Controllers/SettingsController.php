<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsRequest;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

final class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['settings' => Setting::current()->payload()]);
    }

    public function update(SettingsRequest $request): JsonResponse
    {
        $settings = Setting::current();
        $settings->update($request->validated());

        return response()->json(['settings' => $settings->payload()]);
    }
}
