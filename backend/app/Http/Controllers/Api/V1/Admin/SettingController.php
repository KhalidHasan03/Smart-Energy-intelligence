<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Support\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'settings' => Setting::all(),
            'editable_keys' => [
                'default_currency',
                'default_tariff_rate',
                'default_service_charge',
                'high_consumption_threshold_percent',
                'unusual_usage_spike_percent',
                'unusual_usage_min_baseline_kwh',
                'alert_dedup_days',
                'recommendation_dedup_days',
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $rules = [
            'settings' => ['required', 'array'],
            'settings.default_currency' => ['nullable', 'string', 'size:3'],
            'settings.default_tariff_rate' => ['nullable', 'numeric', 'min:0.0001', 'max:10000'],
            'settings.default_service_charge' => ['nullable', 'numeric', 'min:0'],
            'settings.high_consumption_threshold_percent' => ['nullable', 'integer', 'between:5,200'],
            'settings.unusual_usage_spike_percent' => ['nullable', 'integer', 'between:10,500'],
            'settings.unusual_usage_min_baseline_kwh' => ['nullable', 'numeric', 'min:0'],
            'settings.alert_dedup_days' => ['nullable', 'integer', 'between:1,30'],
            'settings.recommendation_dedup_days' => ['nullable', 'integer', 'between:1,365'],
        ];

        $data = $request->validate($rules)['settings'];

        foreach ($data as $key => $value) {
            if ($value !== null) {
                Setting::set($key, $value);
            }
        }

        return response()->json([
            'message' => 'Settings updated.',
            'settings' => Setting::all(),
        ]);
    }
}
