<?php

namespace App\Services\Sales;

use App\Enums\VehicleStatus;
use App\Models\Lead;
use App\Models\Sale;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Leads\LeadPipeline;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaleRecorder
{
    public function __construct(private LeadPipeline $pipeline) {}

    /**
     * Record a sale, mark the unit sold and close the originating lead — all or nothing.
     *
     * The vehicle row is locked (SELECT ... FOR UPDATE) so two consultants desking
     * the same unit at once can't both sell it; the second waits, then sees "sold".
     *
     * @param  array<string, mixed>  $data
     */
    public function record(array $data, User $recordedBy): Sale
    {
        return DB::transaction(function () use ($data, $recordedBy) {
            $vehicle = Vehicle::query()->whereKey($data['vehicle_id'])->lockForUpdate()->firstOrFail();

            if ($vehicle->status === VehicleStatus::Sold) {
                throw ValidationException::withMessages([
                    'vehicle_id' => "Stock #{$vehicle->stock_number} has already been sold.",
                ]);
            }

            $lead = isset($data['lead_id'])
                ? Lead::query()->whereKey($data['lead_id'])->lockForUpdate()->firstOrFail()
                : null;

            if ($lead && $lead->customer_id !== (int) $data['customer_id']) {
                throw ValidationException::withMessages([
                    'lead_id' => 'That lead belongs to a different customer.',
                ]);
            }

            if ($lead?->stage->isClosed()) {
                throw ValidationException::withMessages([
                    'lead_id' => 'That lead is already closed.',
                ]);
            }

            $sale = Sale::create([
                'vehicle_id' => $vehicle->id,
                'customer_id' => $data['customer_id'],
                'lead_id' => $lead?->id,
                // Commission follows the lead owner, not whoever keyed in the deal.
                'salesperson_id' => $lead?->assigned_to ?? $recordedBy->id,
                'sale_price' => $data['sale_price'],
                'trade_in_value' => $data['trade_in_value'] ?? 0,
                'down_payment' => $data['down_payment'] ?? 0,
                'finance_term_months' => $data['finance_term_months'] ?? null,
                'finance_apr' => $data['finance_apr'] ?? null,
                'sold_at' => $data['sold_at'] ?? today(),
            ]);

            $vehicle->update(['status' => VehicleStatus::Sold]);

            if ($lead) {
                $this->pipeline->markWon($lead, $recordedBy);
            }

            return $sale;
        });
    }
}
