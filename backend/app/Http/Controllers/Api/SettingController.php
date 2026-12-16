<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * GET /api/settings/{key} — maybeSingle: objek atau null
     */
    public function show(string $key): JsonResponse
    {
        return response()->json(Setting::find($key));
    }

    /**
     * PUT /api/settings/{key} — upsert
     */
    public function store(Request $request, string $key): JsonResponse
    {
        $data = $request->validate([
            'value' => ['nullable'],
        ]);

        Setting::updateOrCreate(['key' => $key], ['value' => $data['value'] ?? null]);

        return response()->json(Setting::find($key));
    }
}
