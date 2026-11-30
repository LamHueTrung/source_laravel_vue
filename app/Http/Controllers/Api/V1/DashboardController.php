<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\IrrigationService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly IrrigationService $irrigationService
    ) {}

    public function overview(): JsonResponse
    {
        return response()->json(['data' => $this->irrigationService->getDashboardOverview()]);
    }

    public function mapOverview(): JsonResponse
    {
        return response()->json(['data' => $this->irrigationService->getMapOverview()]);
    }
}
