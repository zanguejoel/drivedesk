<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\LeadSource;
use App\Enums\LeadStage;
use App\Enums\ServiceType;
use App\Enums\VehicleStatus;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\ServiceAppointment;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\Leads\LeadPipeline;
use App\Services\Sales\SaleRecorder;
use Carbon\CarbonInterface;
use Database\Factories\VehicleFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Twelve months of believable dealership history.
 *
 * Rather than inserting rows directly, the seeder winds the clock back and drives
 * the real domain services (LeadPipeline, SaleRecorder), so seeded data obeys
 * exactly the same rules — and produces the same audit trail — as the app does.
 */
class DatabaseSeeder extends Seeder
{
    private const LOST_REASONS = [
        'Bought elsewhere', 'Financing declined', 'Price too high',
        'Stopped responding', 'Decided to lease', 'Kept current vehicle',
    ];

    /** Spring and summer are truck season in Alberta. */
    private const SEASONALITY = [
        1 => 0.7, 2 => 0.75, 3 => 0.95, 4 => 1.1, 5 => 1.25, 6 => 1.2,
        7 => 1.15, 8 => 1.1, 9 => 1.0, 10 => 0.95, 11 => 0.85, 12 => 0.9,
    ];

    public function __construct(private LeadPipeline $pipeline, private SaleRecorder $recorder) {}

    public function run(): void
    {
        $today = Carbon::today();

        User::factory()->admin()->create(['name' => 'Morgan Ellis', 'email' => 'manager@drivedesk.test']);

        $consultants = collect([
            ['Priya Sandhu', 'sales@drivedesk.test'],
            ['Marcus Chen', 'marcus@drivedesk.test'],
            ['Aisha Okafor', 'aisha@drivedesk.test'],
            ['Tyler Brooks', 'tyler@drivedesk.test'],
        ])->map(fn ($u) => User::factory()->sales()->create(['name' => $u[0], 'email' => $u[1]]));

        $technicians = collect([
            ['Dana Kowalski', 'service@drivedesk.test'],
            ['Luis Moreno', 'luis@drivedesk.test'],
        ])->map(fn ($u) => User::factory()->service()->create(['name' => $u[0], 'email' => $u[1]]));

        $customers = Customer::factory(180)->create();

        $this->seedSalesHistory($today, $consultants, $customers);
        $this->seedLostLeads($today, $consultants, $customers);
        $inventory = $this->seedInventory();
        $this->seedOpenPipeline($today, $consultants, $customers, $inventory);
        $this->seedServiceLane($today, $technicians, $customers);
    }

    private function seedSalesHistory(CarbonInterface $today, $consultants, Collection $customers): void
    {
        for ($offset = 11; $offset >= 0; $offset--) {
            $monthStart = $today->copy()->startOfMonth()->subMonths($offset);
            $lastDay = $offset === 0 ? $today->copy() : $monthStart->copy()->endOfMonth()->startOfDay();

            $units = 18 * self::SEASONALITY[$monthStart->month] * fake()->randomFloat(2, 0.85, 1.15);
            if ($offset === 0) {
                $units *= $today->day / $today->daysInMonth;
            }

            for ($i = 0; $i < (int) round($units); $i++) {
                $soldAt = $monthStart->copy()
                    ->addDays(fake()->numberBetween(0, (int) $monthStart->diffInDays($lastDay)))
                    ->setTime(fake()->numberBetween(10, 19), fake()->randomElement([0, 15, 30, 45]));

                $rep = $this->pickConsultant($consultants);
                $customer = $customers->random();
                $stockedAt = $soldAt->copy()->subDays(fake()->numberBetween(6, 110));
                $vehicle = $this->at($stockedAt, fn () => Vehicle::factory()->create(['stocked_at' => $stockedAt->toDateString()]));

                $lead = $this->walkLead($rep, $customer, $vehicle, $soldAt->copy()->subDays(fake()->numberBetween(2, 21)), $soldAt);
                $financed = fake()->boolean(80);

                $this->at($soldAt, fn () => $this->recorder->record([
                    'vehicle_id' => $vehicle->id,
                    'customer_id' => $customer->id,
                    'lead_id' => $lead->id,
                    'sale_price' => round((float) $vehicle->list_price * fake()->randomFloat(3, 0.94, 1.0), -1),
                    'trade_in_value' => fake()->boolean(35) ? round(fake()->numberBetween(4000, 22000), -2) : 0,
                    'down_payment' => fake()->randomElement([0, 1000, 2500, 5000]),
                    'finance_term_months' => $financed ? fake()->randomElement([60, 72, 84]) : null,
                    'finance_apr' => $financed ? fake()->randomFloat(2, 4.99, 9.49) : null,
                    'sold_at' => $soldAt->toDateString(),
                ], $rep));
            }
        }
    }

    private function seedLostLeads(CarbonInterface $today, $consultants, Collection $customers): void
    {
        foreach (range(1, 140) as $_) {
            $createdAt = $today->copy()->subDays(fake()->numberBetween(4, 360))->setTime(fake()->numberBetween(9, 19), 0);
            $lostAt = $createdAt->copy()->addDays(fake()->numberBetween(2, 18))->min(now()->subHour());
            $rep = $this->pickConsultant($consultants);

            $lead = $this->walkLead($rep, $customers->random(), null, $createdAt, $lostAt, keep: fake()->numberBetween(0, 3));

            $this->at($lostAt, fn () => $this->pipeline->transition(
                $lead, LeadStage::Lost, $rep, fake()->randomElement(self::LOST_REASONS),
            ));
        }
    }

    private function seedInventory(): Collection
    {
        // Skewed young, with a tail of 90+ day units for the aging report.
        Vehicle::factory(96)
            ->state(fn () => ['stocked_at' => now()->subDays((int) (fake()->randomFloat(3, 0, 1) ** 1.7 * 160))->toDateString()])
            ->create();

        Vehicle::factory(6)->reserved()->create();

        return Vehicle::query()->where('status', VehicleStatus::Available)->get();
    }

    private function seedOpenPipeline(CarbonInterface $today, $consultants, Collection $customers, Collection $inventory): void
    {
        foreach (range(1, 52) as $i) {
            $createdAt = $today->copy()->subDays(fake()->numberBetween(0, 26))->setTime(fake()->numberBetween(9, 18), fake()->randomElement([0, 30]));
            $createdAt = $createdAt->min(now()->subHour());

            // A handful of fresh web leads are still waiting for the manager to assign them.
            $rep = $i <= 6 ? null : $this->pickConsultant($consultants);
            $keep = $rep ? fake()->numberBetween(0, 3) : 0;

            $this->walkLead($rep ?? $consultants->first(), $customers->random(), $inventory->random(), $createdAt, now()->subMinutes(5), keep: $keep, assign: $rep !== null);
        }
    }

    private function seedServiceLane(CarbonInterface $today, $technicians, Collection $customers): void
    {
        $parts = [
            ServiceType::OilChange->value => [45, 95], ServiceType::TireSwap->value => [0, 60],
            ServiceType::BrakeService->value => [220, 640], ServiceType::Inspection->value => [0, 80],
            ServiceType::Diagnostics->value => [0, 350], ServiceType::Recall->value => [0, 0],
        ];

        for ($day = $today->copy()->subDays(30); $day->lte($today->copy()->addDays(10)); $day->addDay()) {
            if ($day->isSunday()) {
                continue;
            }

            foreach ($technicians as $tech) {
                $cursor = $day->copy()->setTime(8, 0);
                $close = $day->copy()->setTime($day->isSaturday() ? 13 : 17, 0);

                while (true) {
                    $type = fake()->randomElement(ServiceType::cases());
                    $duration = $type->defaultDurationMinutes();

                    if ($cursor->copy()->addMinutes($duration)->gt($close)) {
                        break;
                    }

                    if (fake()->boolean(72)) {
                        $done = $cursor->copy()->addMinutes($duration)->lt(now());
                        $status = match (true) {
                            $done && fake()->boolean(6) => AppointmentStatus::Cancelled,
                            $done => AppointmentStatus::Completed,
                            $cursor->lt(now()) => AppointmentStatus::InProgress,
                            default => AppointmentStatus::Scheduled,
                        };
                        [$make, $model] = fake()->randomElement(VehicleFactory::CATALOG);

                        ServiceAppointment::create([
                            'customer_id' => $customers->random()->id,
                            'technician_id' => $tech->id,
                            'vehicle_description' => fake()->numberBetween(2012, now()->year)." {$make} {$model}",
                            'vin' => VehicleFactory::vin(),
                            'service_type' => $type,
                            'scheduled_at' => $cursor->copy(),
                            'duration_minutes' => $duration,
                            'status' => $status,
                            'labor_rate' => config('drivedesk.labor_rate'),
                            'labor_hours' => $status === AppointmentStatus::Completed ? round($duration / 60 * fake()->randomFloat(2, 0.8, 1.3), 1) : 0,
                            'parts_cost' => $status === AppointmentStatus::Completed ? fake()->numberBetween(...$parts[$type->value]) : 0,
                        ]);
                    }

                    $cursor->addMinutes($duration + fake()->randomElement([0, 15, 30]));
                }
            }
        }
    }

    /**
     * Open a lead and advance it through a plausible path, spreading the moves
     * evenly between $openedAt and $until. $keep limits how far it gets
     * (0 = stays New); null walks the full path, ready to be sold.
     */
    private function walkLead(User $rep, Customer $customer, ?Vehicle $vehicle, CarbonInterface $openedAt, CarbonInterface $until, ?int $keep = null, bool $assign = true): Lead
    {
        $lead = $this->at($openedAt, fn () => $this->pipeline->open([
            'customer_id' => $customer->id,
            'vehicle_id' => $vehicle?->id,
            'assigned_to' => $assign ? $rep->id : null,
            'source' => fake()->randomElement([
                LeadSource::Website, LeadSource::Website, LeadSource::Website, LeadSource::WalkIn,
                LeadSource::WalkIn, LeadSource::Phone, LeadSource::Referral, LeadSource::Marketplace,
            ]),
            'notes' => fake()->optional(0.4)->randomElement([
                'Wants to trade in current vehicle', 'Pre-approved with their bank', 'Needs towing package',
                'Comparing against a competitor quote', 'Looking for winter tires included', 'Cash buyer',
            ]),
        ], $rep));

        $path = [LeadStage::Contacted];
        if (fake()->boolean(70)) {
            $path[] = LeadStage::TestDrive;
        }
        if (fake()->boolean(65)) {
            $path[] = LeadStage::Negotiation;
        }
        if ($keep !== null) {
            $path = array_slice($path, 0, $keep);
        }

        $step = max(1, intdiv((int) $openedAt->diffInMinutes($until), count($path) + 1));
        $moment = $openedAt->copy();

        foreach ($path as $stage) {
            $moment = $moment->copy()->addMinutes($step);
            $this->at($moment, fn () => $this->pipeline->transition($lead, $stage, $rep));
        }

        return $lead;
    }

    private function pickConsultant($consultants): User
    {
        // Uneven on purpose, so the leaderboard has a clear top performer.
        return $consultants[fake()->randomElement([0, 0, 0, 0, 0, 1, 1, 1, 1, 2, 2, 2, 3, 3])];
    }

    /**
     * Run $callback with the clock frozen at $moment.
     */
    private function at(CarbonInterface $moment, callable $callback): mixed
    {
        Carbon::setTestNow($moment);

        try {
            return $callback();
        } finally {
            Carbon::setTestNow();
        }
    }
}
