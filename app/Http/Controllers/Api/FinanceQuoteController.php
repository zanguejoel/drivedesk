<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\FinanceQuoteRequest;
use App\Services\Finance\LoanCalculator;
use Illuminate\Http\JsonResponse;

class FinanceQuoteController extends Controller
{
    public function __invoke(FinanceQuoteRequest $request, LoanCalculator $calculator): JsonResponse
    {
        $quote = $calculator->quote(
            price: (float) $request->input('price'),
            aprPercent: (float) $request->input('apr'),
            termMonths: $request->integer('term_months'),
            downPayment: (float) $request->input('down_payment', 0),
            tradeIn: (float) $request->input('trade_in', 0),
            taxRate: (float) $request->input('tax_rate', config('drivedesk.sales_tax_rate')),
        );

        return response()->json(['data' => $quote->toArray()]);
    }
}
