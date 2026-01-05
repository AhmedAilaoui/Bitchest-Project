<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StatsService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    private StatsService $stats;

    public function __construct(StatsService $stats)
    {
        $this->stats = $stats;
    }

    public function stats(): JsonResponse
    {
        $stats = $this->stats->forAdmin();
        return $this->successResponse($stats, 'Statistiques admin récupérées avec succès');
    }
}
