<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\RoomCostSplitService;
use App\Http\Controllers\Controller;
use App\Http\Requests\BillSplitRequest;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillSplitController extends Controller
{
    public function __construct(
        private readonly RoomCostSplitService $splitService,
    ) {
    }

    public function show(BillSplitRequest $request, Property $property): JsonResponse
    {
        $result = $this->splitService->split($property, $request->validated());

        return response()->json(['data' => $result]);
    }

    public function export(BillSplitRequest $request, Property $property): StreamedResponse
    {
        $result = $this->splitService->split($property, $request->validated());
        $filename = 'bill-split-property-'.$property->id.'-'.now()->format('Y-m').'.csv';

        return response()->streamDownload(function () use ($result): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Room', 'Appliances', 'Estimated Daily kWh', 'Period kWh', 'Cost', 'Share %', 'People', 'Cost Per Person']);
            foreach ($result['rooms'] as $row) {
                fputcsv($out, [
                    $row['room_name'],
                    $row['appliance_count'],
                    $row['estimated_daily_kwh'],
                    $row['kwh'],
                    $row['cost'],
                    $row['share_percent'],
                    $row['people_count'],
                    $row['share_per_person'],
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, ['TOTAL', '', '', $result['totals']['kwh'], $result['totals']['cost'], 100, $result['totals']['people_count'], $result['totals']['cost_per_person']]);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
