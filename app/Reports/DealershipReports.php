<?php

namespace App\Reports;

use App\Enums\AppointmentStatus;
use App\Enums\LeadStage;
use App\Enums\UserRole;
use App\Enums\VehicleStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Connection;

/**
 * Management reporting, written as hand-tuned SQL rather than Eloquent: CTEs,
 * window functions and conditional aggregation let the database do in one
 * round-trip what would otherwise be N queries and a lot of PHP looping.
 */
final class DealershipReports
{
    private SqlDialect $sql;

    public function __construct(private Connection $db)
    {
        $this->sql = new SqlDialect($db->getDriverName());
    }

    /**
     * Headline numbers for the dashboard, month-to-date vs the same span last month.
     *
     * @return array<string, array<string, float|int|null>>
     */
    public function kpis(CarbonInterface $asOf): array
    {
        $today = $asOf->copy()->startOfDay();
        $tomorrow = $today->copy()->addDay()->toDateString();
        $monthStart = $today->copy()->startOfMonth()->toDateString();
        $priorStart = $today->copy()->startOfMonth()->subMonth()->toDateString();
        $priorEnd = $today->copy()->subMonthNoOverflow()->addDay()->toDateString();

        // One pass over two months of sales, split into buckets with CASE.
        $sales = $this->db->selectOne(<<<'SQL'
            SELECT
                SUM(CASE WHEN s.sold_at >= ? THEN 1 ELSE 0 END) AS units_mtd,
                SUM(CASE WHEN s.sold_at >= ? THEN s.sale_price ELSE 0 END) AS revenue_mtd,
                SUM(CASE WHEN s.sold_at >= ? THEN s.sale_price - v.cost ELSE 0 END) AS gross_mtd,
                SUM(CASE WHEN s.sold_at < ? THEN 1 ELSE 0 END) AS units_prior,
                SUM(CASE WHEN s.sold_at < ? THEN s.sale_price ELSE 0 END) AS revenue_prior
            FROM sales s
            JOIN vehicles v ON v.id = s.vehicle_id
            WHERE s.sold_at >= ? AND s.sold_at < ?
            SQL, [$monthStart, $monthStart, $monthStart, $priorEnd, $priorEnd, $priorStart, $tomorrow]);

        $daysInStock = $this->sql->daysBetween('stocked_at', '?');
        $inventory = $this->db->selectOne(<<<SQL
            SELECT COUNT(*) AS units,
                   SUM(list_price) AS retail_value,
                   SUM(cost) AS capital,
                   AVG({$daysInStock}) AS avg_days
            FROM vehicles
            WHERE status <> ? AND deleted_at IS NULL
            SQL, [$today->toDateString(), VehicleStatus::Sold->value]);

        $openStages = array_map(fn (LeadStage $s) => $s->value, LeadStage::open());
        $placeholders = implode(', ', array_fill(0, count($openStages), '?'));
        $leads = $this->db->selectOne(<<<SQL
            SELECT SUM(CASE WHEN stage IN ({$placeholders}) THEN 1 ELSE 0 END) AS open_leads,
                   SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS new_this_week
            FROM leads
            SQL, [...$openStages, $today->copy()->startOfWeek()->toDateString()]);

        $service = $this->db->selectOne(<<<'SQL'
            SELECT SUM(CASE WHEN scheduled_at >= ? AND status <> ? THEN 1 ELSE 0 END) AS today_count,
                   SUM(CASE WHEN status = ? THEN labor_hours * labor_rate + parts_cost ELSE 0 END) AS revenue_mtd
            FROM service_appointments
            WHERE scheduled_at >= ? AND scheduled_at < ?
            SQL, [
            $today->toDateString(), AppointmentStatus::Cancelled->value,
            AppointmentStatus::Completed->value,
            $monthStart, $tomorrow,
        ]);

        return [
            'inventory' => [
                'units' => (int) $inventory->units,
                'retail_value' => self::money($inventory->retail_value),
                'capital' => self::money($inventory->capital),
                'avg_days_in_stock' => $inventory->avg_days === null ? null : round((float) $inventory->avg_days, 1),
            ],
            'sales' => [
                'units_mtd' => (int) $sales->units_mtd,
                'revenue_mtd' => self::money($sales->revenue_mtd),
                'gross_mtd' => self::money($sales->gross_mtd),
                'units_prior' => (int) $sales->units_prior,
                'revenue_prior' => self::money($sales->revenue_prior),
            ],
            'leads' => [
                'open' => (int) $leads->open_leads,
                'new_this_week' => (int) $leads->new_this_week,
            ],
            'service' => [
                'appointments_today' => (int) $service->today_count,
                'revenue_mtd' => self::money($service->revenue_mtd),
            ],
        ];
    }

    /**
     * Units, revenue and gross per month with a running total and month-over-month change.
     *
     * A recursive CTE generates the calendar so months with zero sales still appear
     * (otherwise LAG() would compare against the wrong month).
     *
     * @return list<array{period: string, units: int, revenue: float, gross: float, running_revenue: float, revenue_change: float|null}>
     */
    public function monthlySales(CarbonInterface $from, CarbonInterface $to): array
    {
        $firstMonth = $from->copy()->startOfMonth();
        $lastMonth = $to->copy()->startOfMonth();

        $monthOfSale = $this->sql->yearMonth('s.sold_at');
        $monthOfSeries = $this->sql->yearMonth('m.period_start');

        $rows = $this->db->select(<<<SQL
            WITH RECURSIVE months (period_start) AS (
                SELECT {$this->sql->date('?')}
                UNION ALL
                SELECT {$this->sql->addMonth('period_start')}
                FROM months
                WHERE period_start < {$this->sql->date('?')}
            ),
            monthly AS (
                SELECT {$monthOfSale} AS period,
                       COUNT(*) AS units,
                       SUM(s.sale_price) AS revenue,
                       SUM(s.sale_price - v.cost) AS gross
                FROM sales s
                JOIN vehicles v ON v.id = s.vehicle_id
                WHERE s.sold_at >= ? AND s.sold_at < ?
                GROUP BY {$monthOfSale}
            )
            SELECT {$monthOfSeries} AS period,
                   COALESCE(x.units, 0) AS units,
                   COALESCE(x.revenue, 0) AS revenue,
                   COALESCE(x.gross, 0) AS gross,
                   SUM(COALESCE(x.revenue, 0)) OVER (ORDER BY m.period_start) AS running_revenue,
                   COALESCE(x.revenue, 0) - LAG(COALESCE(x.revenue, 0)) OVER (ORDER BY m.period_start) AS revenue_change
            FROM months m
            LEFT JOIN monthly x ON x.period = {$monthOfSeries}
            ORDER BY m.period_start
            SQL, [
            $firstMonth->toDateString(),
            $lastMonth->toDateString(),
            $firstMonth->toDateString(),
            $lastMonth->copy()->addMonth()->toDateString(),
        ]);

        return array_map(fn (object $row) => [
            'period' => $row->period,
            'units' => (int) $row->units,
            'revenue' => self::money($row->revenue),
            'gross' => self::money($row->gross),
            'running_revenue' => self::money($row->running_revenue),
            'revenue_change' => $row->revenue_change === null ? null : self::money($row->revenue_change),
        ], $rows);
    }

    /**
     * Consultant ranking by front-end gross, with close rate from the lead pipeline.
     *
     * @return list<array<string, mixed>>
     */
    public function leaderboard(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = $from->copy()->startOfDay()->toDateString();
        $end = $to->copy()->addDay()->startOfDay()->toDateString();

        $rows = $this->db->select(<<<'SQL'
            WITH sales_stats AS (
                SELECT s.salesperson_id,
                       COUNT(*) AS units,
                       SUM(s.sale_price) AS revenue,
                       SUM(s.sale_price - v.cost) AS gross
                FROM sales s
                JOIN vehicles v ON v.id = s.vehicle_id
                WHERE s.sold_at >= ? AND s.sold_at < ?
                GROUP BY s.salesperson_id
            ),
            lead_stats AS (
                SELECT l.assigned_to,
                       COUNT(*) AS closed_leads,
                       SUM(CASE WHEN l.stage = ? THEN 1 ELSE 0 END) AS won_leads
                FROM leads l
                WHERE l.closed_at >= ? AND l.closed_at < ?
                  AND l.assigned_to IS NOT NULL
                GROUP BY l.assigned_to
            )
            SELECT u.id,
                   u.name,
                   COALESCE(ss.units, 0) AS units,
                   COALESCE(ss.revenue, 0) AS revenue,
                   COALESCE(ss.gross, 0) AS gross,
                   CASE WHEN ss.units > 0 THEN 1.0 * ss.gross / ss.units ELSE 0 END AS avg_gross,
                   CASE WHEN ls.closed_leads > 0
                        THEN ROUND(100.0 * ls.won_leads / ls.closed_leads, 1)
                   END AS close_rate,
                   RANK() OVER (ORDER BY COALESCE(ss.gross, 0) DESC) AS rank_position
            FROM users u
            LEFT JOIN sales_stats ss ON ss.salesperson_id = u.id
            LEFT JOIN lead_stats ls ON ls.assigned_to = u.id
            WHERE u.role = ?
            ORDER BY rank_position, u.name
            SQL, [$start, $end, LeadStage::Won->value, $start, $end, UserRole::Sales->value]);

        return array_map(fn (object $row) => [
            'rank' => (int) $row->rank_position,
            'user_id' => (int) $row->id,
            'name' => $row->name,
            'units' => (int) $row->units,
            'revenue' => self::money($row->revenue),
            'gross' => self::money($row->gross),
            'avg_gross' => self::money($row->avg_gross),
            'close_rate' => $row->close_rate === null ? null : (float) $row->close_rate,
        ], $rows);
    }

    /**
     * Unsold stock grouped into age buckets — capital tied up in aging units is
     * the number a used-car manager watches most closely.
     *
     * @return list<array{bucket: string, units: int, capital: float, avg_days: float|null}>
     */
    public function inventoryAging(CarbonInterface $asOf): array
    {
        $days = $this->sql->daysBetween('v.stocked_at', '?');

        $rows = $this->db->select(<<<SQL
            SELECT CASE
                       WHEN days_in_stock <= 30 THEN '0-30'
                       WHEN days_in_stock <= 60 THEN '31-60'
                       WHEN days_in_stock <= 90 THEN '61-90'
                       ELSE '90+'
                   END AS bucket,
                   COUNT(*) AS units,
                   SUM(cost) AS capital,
                   AVG(days_in_stock) AS avg_days
            FROM (
                SELECT v.cost, {$days} AS days_in_stock
                FROM vehicles v
                WHERE v.status <> ? AND v.deleted_at IS NULL
            ) aged
            GROUP BY bucket
            SQL, [$asOf->toDateString(), VehicleStatus::Sold->value]);

        $byBucket = collect($rows)->keyBy('bucket');

        return array_map(function (string $bucket) use ($byBucket) {
            $row = $byBucket->get($bucket);

            return [
                'bucket' => $bucket,
                'units' => (int) ($row->units ?? 0),
                'capital' => self::money($row->capital ?? 0),
                'avg_days' => isset($row->avg_days) ? round((float) $row->avg_days, 1) : null,
            ];
        }, ['0-30', '31-60', '61-90', '90+']);
    }

    /**
     * How many leads created in the window reached each stage, plus lead-source quality.
     *
     * @return array<string, mixed>
     */
    public function leadFunnel(CarbonInterface $from, CarbonInterface $to): array
    {
        $start = $from->copy()->startOfDay()->toDateString();
        $end = $to->copy()->addDay()->startOfDay()->toDateString();

        $reached = collect($this->db->select(<<<'SQL'
            SELECT c.to_stage AS stage, COUNT(DISTINCT c.lead_id) AS leads
            FROM lead_stage_changes c
            JOIN leads l ON l.id = c.lead_id
            WHERE l.created_at >= ? AND l.created_at < ?
            GROUP BY c.to_stage
            SQL, [$start, $end]))->pluck('leads', 'stage')->map(fn ($n) => (int) $n);

        $entered = max($reached->get(LeadStage::New->value, 0), 1);

        $stages = array_map(fn (LeadStage $stage) => [
            'stage' => $stage->value,
            'label' => $stage->label(),
            'leads' => $reached->get($stage->value, 0),
            'conversion' => round(100 * $reached->get($stage->value, 0) / $entered, 1),
        ], LeadStage::funnel());

        $daysToClose = $this->sql->daysBetween('created_at', 'closed_at');
        $avgDaysToClose = $this->db->selectOne(<<<SQL
            SELECT AVG({$daysToClose}) AS avg_days
            FROM leads
            WHERE stage = ? AND created_at >= ? AND created_at < ?
            SQL, [LeadStage::Won->value, $start, $end])->avg_days;

        $sources = $this->db->select(<<<'SQL'
            SELECT source,
                   COUNT(*) AS total,
                   SUM(CASE WHEN stage = ? THEN 1 ELSE 0 END) AS won,
                   ROUND(
                       100.0 * SUM(CASE WHEN stage = ? THEN 1 ELSE 0 END)
                       / NULLIF(SUM(CASE WHEN stage IN (?, ?) THEN 1 ELSE 0 END), 0),
                   1) AS close_rate
            FROM leads
            WHERE created_at >= ? AND created_at < ?
            GROUP BY source
            ORDER BY won DESC, total DESC
            SQL, [
            LeadStage::Won->value, LeadStage::Won->value,
            LeadStage::Won->value, LeadStage::Lost->value,
            $start, $end,
        ]);

        return [
            'stages' => $stages,
            'lost' => $reached->get(LeadStage::Lost->value, 0),
            'avg_days_to_close' => $avgDaysToClose === null ? null : round((float) $avgDaysToClose, 1),
            'sources' => array_map(fn (object $row) => [
                'source' => $row->source,
                'total' => (int) $row->total,
                'won' => (int) $row->won,
                'close_rate' => $row->close_rate === null ? null : (float) $row->close_rate,
            ], $sources),
        ];
    }

    /**
     * Average turn (stocked → sold) and gross by make, for makes with enough volume to matter.
     *
     * @return list<array{make: string, units: int, avg_days_to_sell: float, avg_gross: float}>
     */
    public function daysToSellByMake(CarbonInterface $from, CarbonInterface $to, int $minUnits = 2): array
    {
        $days = $this->sql->daysBetween('v.stocked_at', 's.sold_at');

        $rows = $this->db->select(<<<SQL
            SELECT v.make,
                   COUNT(*) AS units,
                   AVG({$days}) AS avg_days_to_sell,
                   AVG(s.sale_price - v.cost) AS avg_gross
            FROM sales s
            JOIN vehicles v ON v.id = s.vehicle_id
            WHERE s.sold_at >= ? AND s.sold_at < ?
            GROUP BY v.make
            HAVING COUNT(*) >= ?
            ORDER BY avg_days_to_sell
            SQL, [$from->toDateString(), $to->copy()->addDay()->toDateString(), $minUnits]);

        return array_map(fn (object $row) => [
            'make' => $row->make,
            'units' => (int) $row->units,
            'avg_days_to_sell' => round((float) $row->avg_days_to_sell, 1),
            'avg_gross' => self::money($row->avg_gross),
        ], $rows);
    }

    private static function money(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }
}
