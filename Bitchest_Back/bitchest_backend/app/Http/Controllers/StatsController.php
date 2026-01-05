<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class StatsController extends Controller
{
    private StatsService $stats;

    public function __construct(StatsService $stats)
    {
        $this->stats = $stats;
    }

    public function index(Request $request): JsonResponse
    {
        $stats = $this->stats->forUser($request->user());
        return $this->successResponse($stats, 'Statistiques récupérées avec succès');
    }
}
