<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\Setting;
use Illuminate\Http\JsonResponse;

/**
 * Public platform defaults — lets the SPA render forms without
 * any hardcoded currency or tariff values.
 */
class PlatformDefaultController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'currency' => Setting::get('default_currency', 'USD'),
            'tariff_rate' => (float) Setting::get('default_tariff_rate', 0.15),
            'service_charge' => (float) Setting::get('default_service_charge', 0),
        ]);
    }
}
