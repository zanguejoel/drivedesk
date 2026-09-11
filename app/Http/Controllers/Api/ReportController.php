<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Reports\DealershipReports;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    /** Keys holding cost-derived figures, stripped for anyone without view-financials. */
    private const FINANCIAL_KEYS = ['gross', 'gross_mtd', 'avg_gross', 'capital'];

    public function __construct(private DealershipReports $reports) {}

    public function dashboard(Request $request): JsonResponse
    {
        $today = Carbon::today();

        return $this->respond($request, [
            'as_of' => $today->toDateString(),
            'kpis' => $this->reports->kpis($today),
            'monthly_sales' => $this->reports->monthlySales($today->copy()->subMonths(11), $today),
            'inventory_aging' => $this->reports->inventoryAging($today),
            'leaderboard' => $this->reports->leaderboard($today->copy()->startOfMonth(), $today),
            'lead_funnel' => $this->reports->leadFunnel($today->copy()->subDays(90), $today),
        ]);
    }

    public function monthlySales(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request, Carbon::today()->subMonths(11)->startOfMonth());

        return $this->respond($request, ['data' => $this->reports->monthlySales($from, $to)]);
    }

    public function leaderboard(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request, Carbon::today()->startOfMonth());

        return $this->respond($request, ['data' => $this->reports->leaderboard($from, $to)]);
    }

    public function inventoryAging(Request $request): JsonResponse
    {
        return $this->respond($request, ['data' => $this->reports->inventoryAging(Carbon::today())]);
    }

    public function leadFunnel(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request, Carbon::today()->subDays(90));

        return $this->respond($request, ['data' => $this->reports->leadFunnel($from, $to)]);
    }

    public function daysToSell(Request $request): JsonResponse
    {
        [$from, $to] = $this->range($request, Carbon::today()->subYear());

        return $this->respond($request, ['data' => $this->reports->daysToSellByMake($from, $to)]);
    }

    /** @return array{CarbonInterface, CarbonInterface} */
    private function range(Request $request, CarbonInterface $defaultFrom): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return [$request->date('from') ?? $defaultFrom, $request->date('to') ?? Carbon::today()];
    }

    private function respond(Request $request, array $payload): JsonResponse
    {
        if (! $request->user()->can('view-financials')) {
            $payload = $this->withoutKeys($payload, self::FINANCIAL_KEYS);
        }

        return response()->json($payload);
    }

    private function withoutKeys(array $data, array $keys): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            if (in_array($key, $keys, true)) {
                continue;
            }

            $clean[$key] = is_array($value) ? $this->withoutKeys($value, $keys) : $value;
        }

        return $clean;
    }
}
