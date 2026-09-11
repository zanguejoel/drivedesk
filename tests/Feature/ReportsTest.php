<?php

namespace Tests\Feature;

use App\Enums\LeadStage;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Sale;
use App\Models\ServiceAppointment;
use App\Models\User;
use App\Models\Vehicle;
use App\Reports\DealershipReports;
use App\Services\Leads\LeadPipeline;
use App\Services\Sales\SaleRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * These run the raw SQL in DealershipReports. Locally that's SQLite; CI runs the
 * same suite against MySQL 8, so both dialect branches are covered.
 */
class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private DealershipReports $reports;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-06-15 12:00'));
        $this->reports = app(DealershipReports::class);
    }

    private function sell(User $rep, float $price, float $cost, string $soldAt, int $daysInStock = 30): Sale
    {
        $vehicle = Vehicle::factory()->sold()->create([
            'cost' => $cost,
            'list_price' => $price,
            'stocked_at' => Carbon::parse($soldAt)->subDays($daysInStock)->toDateString(),
        ]);

        return Sale::factory()->for($rep, 'salesperson')->for($vehicle)->create(['sale_price' => $price, 'sold_at' => $soldAt]);
    }

    public function test_monthly_sales_fill_empty_months_and_keep_a_running_total(): void
    {
        $rep = User::factory()->sales()->create();
        $this->sell($rep, 30000, 27000, '2026-04-03');
        $this->sell($rep, 20000, 18500, '2026-04-30');
        $this->sell($rep, 45000, 41000, '2026-06-15'); // today — the upper bound is inclusive

        $rows = $this->reports->monthlySales(Carbon::parse('2026-04-01'), Carbon::today());

        $this->assertSame(['2026-04', '2026-05', '2026-06'], array_column($rows, 'period'));
        $this->assertSame([2, 0, 1], array_column($rows, 'units'));
        $this->assertSame([50000.0, 0.0, 45000.0], array_column($rows, 'revenue'));
        $this->assertSame([4500.0, 0.0, 4000.0], array_column($rows, 'gross'));
        $this->assertSame([50000.0, 50000.0, 95000.0], array_column($rows, 'running_revenue'));
        $this->assertSame([null, -50000.0, 45000.0], array_column($rows, 'revenue_change'));
    }

    public function test_leaderboard_ranks_by_gross_and_reports_close_rate(): void
    {
        $priya = User::factory()->sales()->create(['name' => 'Priya']);
        $marcus = User::factory()->sales()->create(['name' => 'Marcus']);
        $idle = User::factory()->sales()->create(['name' => 'Tyler']);
        User::factory()->admin()->create(); // managers aren't on the board

        $this->sell($priya, 50000, 44000, '2026-06-02'); // 6,000
        $this->sell($marcus, 30000, 27000, '2026-06-05'); // 3,000
        $this->sell($marcus, 32000, 30000, '2026-06-09'); // 2,000
        $this->sell($priya, 90000, 10000, '2026-05-20'); // last month: excluded

        Lead::factory()->for($priya, 'assignee')->stage(LeadStage::Won)->create();
        Lead::factory()->for($priya, 'assignee')->stage(LeadStage::Lost)->create();
        Lead::factory()->for($priya, 'assignee')->stage(LeadStage::Lost)->create();
        Lead::factory()->for($priya, 'assignee')->stage(LeadStage::Negotiation)->create(); // still open

        $board = $this->reports->leaderboard(Carbon::parse('2026-06-01'), Carbon::today());

        $this->assertSame(['Priya', 'Marcus', 'Tyler'], array_column($board, 'name'));
        $this->assertSame([1, 2, 3], array_column($board, 'rank'));
        $this->assertSame([1, 2, 0], array_column($board, 'units'));
        $this->assertSame([6000.0, 5000.0, 0.0], array_column($board, 'gross'));
        $this->assertSame(2500.0, $board[1]['avg_gross']);
        $this->assertSame(33.3, $board[0]['close_rate']);
        $this->assertNull($board[2]['close_rate']);
    }

    public function test_inventory_aging_buckets_unsold_units(): void
    {
        foreach ([5, 30, 31, 75, 120, 200] as $days) {
            Vehicle::factory()->stockedDaysAgo($days)->create(['cost' => 10000]);
        }
        Vehicle::factory()->sold()->stockedDaysAgo(300)->create();
        Vehicle::factory()->stockedDaysAgo(10)->create()->delete();

        $aging = collect($this->reports->inventoryAging(Carbon::today()))->keyBy('bucket');

        $this->assertSame(['0-30', '31-60', '61-90', '90+'], $aging->keys()->all());
        $this->assertSame([2, 1, 1, 2], $aging->pluck('units')->all());
        $this->assertSame(20000.0, $aging['90+']['capital']);
        $this->assertSame(160.0, $aging['90+']['avg_days']);
    }

    public function test_lead_funnel_counts_leads_that_reached_each_stage(): void
    {
        $rep = User::factory()->sales()->create();
        $pipeline = app(LeadPipeline::class);
        $open = fn () => $pipeline->open(['customer_id' => Customer::factory()->create()->id, 'assigned_to' => $rep->id, 'source' => 'website'], $rep);

        $a = $open();
        $pipeline->transition($a, LeadStage::Contacted, $rep);
        $pipeline->transition($a, LeadStage::TestDrive, $rep);

        $b = $open();
        $pipeline->transition($b, LeadStage::Contacted, $rep);
        $pipeline->transition($b, LeadStage::Lost, $rep, 'Price too high');

        $c = $open();
        $pipeline->transition($c, LeadStage::Contacted, $rep);
        $this->travel(4)->days();
        app(SaleRecorder::class)->record([
            'vehicle_id' => Vehicle::factory()->create()->id,
            'customer_id' => $c->customer_id,
            'lead_id' => $c->id,
            'sale_price' => 30000,
        ], $rep);

        $open(); // untouched

        $funnel = $this->reports->leadFunnel(Carbon::parse('2026-06-01'), Carbon::today()->addDays(4));
        $stages = collect($funnel['stages'])->keyBy('stage');

        $this->assertSame(4, $stages['new']['leads']);
        $this->assertSame(3, $stages['contacted']['leads']);
        $this->assertSame(1, $stages['test_drive']['leads']);
        $this->assertSame(1, $stages['won']['leads']);
        $this->assertSame(25.0, $stages['won']['conversion']);
        $this->assertSame(1, $funnel['lost']);
        $this->assertSame(4.0, $funnel['avg_days_to_close']);
        $this->assertSame([['source' => 'website', 'total' => 4, 'won' => 1, 'close_rate' => 50.0]], $funnel['sources']);
    }

    public function test_kpis_compare_month_to_date_with_the_same_span_last_month(): void
    {
        $rep = User::factory()->sales()->create();
        $this->sell($rep, 40000, 36000, '2026-06-03');
        $this->sell($rep, 30000, 27500, '2026-06-14');
        $this->sell($rep, 25000, 23000, '2026-05-10'); // within May 1–15
        $this->sell($rep, 99000, 90000, '2026-05-28'); // after May 15: not comparable

        Vehicle::factory()->count(3)->create(['list_price' => 20000, 'cost' => 18000]);
        ServiceAppointment::factory()->completed(laborHours: 2, partsCost: 100)->create(['scheduled_at' => '2026-06-10 09:00', 'labor_rate' => 150]);

        $kpis = $this->reports->kpis(Carbon::today());

        $this->assertSame(2, $kpis['sales']['units_mtd']);
        $this->assertSame(70000.0, $kpis['sales']['revenue_mtd']);
        $this->assertSame(6500.0, $kpis['sales']['gross_mtd']);
        $this->assertSame(1, $kpis['sales']['units_prior']);
        $this->assertSame(3, $kpis['inventory']['units']);
        $this->assertSame(60000.0, $kpis['inventory']['retail_value']);
        $this->assertSame(400.0, $kpis['service']['revenue_mtd']);
    }

    public function test_dashboard_redacts_cost_figures_for_non_managers(): void
    {
        $this->sell(User::factory()->sales()->create(), 40000, 36000, '2026-06-03');

        $this->actingAs(User::factory()->admin()->create())->getJson('/api/reports/dashboard')
            ->assertOk()
            ->assertJsonPath('kpis.sales.gross_mtd', 4000)
            ->assertJsonStructure(['kpis', 'monthly_sales' => [['period', 'gross']], 'inventory_aging', 'leaderboard', 'lead_funnel']);

        $this->actingAs(User::factory()->sales()->create())->getJson('/api/reports/dashboard')
            ->assertOk()
            ->assertJsonMissingPath('kpis.sales.gross_mtd')
            ->assertJsonMissingPath('monthly_sales.0.gross')
            ->assertJsonMissingPath('inventory_aging.0.capital')
            ->assertJsonPath('monthly_sales.11.revenue', 40000);
    }
}
