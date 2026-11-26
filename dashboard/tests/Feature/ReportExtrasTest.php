<?php

namespace Tests\Feature;

use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** U9 comparison with the previous period, R29 guest mix per hour/day, R24 daily service score. */
class ReportExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function guest(string $at, ?string $age = null, ?string $gender = null): void
    {
        DB::table('visits')->insert(['track_id' => 1, 'entered_at' => $at, 'role' => 'customer', 'age_est' => $age, 'gender_est' => $gender]);
    }

    public function test_today_is_compared_with_the_same_weekday_last_week_up_to_the_same_time(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 12:00:00');  // Wednesday noon
        $this->guest('2026-11-25 10:00:00');
        $this->guest('2026-11-25 11:00:00');
        $this->guest('2026-11-25 11:30:00');
        $this->guest('2026-11-18 10:00:00');  // last Wednesday, before noon: counted
        $this->guest('2026-11-18 13:00:00');  // last Wednesday after noon: today has not got there yet
        $this->guest('2026-11-24 10:00:00');  // yesterday: not the same weekday
        DB::table('table_sessions')->insert([
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-25 10:00:00', 'wait_seconds' => 600],
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-18 10:00:00', 'wait_seconds' => 900],
        ]);

        $p = app(StatsService::class)->stats('today', $now)['previous'];

        $this->assertSame(1, $p['visitors']);
        $this->assertEqualsWithDelta(900.0, $p['avg_food_wait_seconds'], 0.01);
        $this->assertSame('dari minggu lalu', $p['label']);
    }

    public function test_seven_and_thirty_days_are_compared_with_the_period_before(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 12:00:00');
        $this->guest('2026-11-17 10:00:00');  // 8 days ago: in the 7 days before the last 7
        $this->guest('2026-10-20 10:00:00');  // 36 days ago: in the 30 days before the last 30
        $s = app(StatsService::class);

        $this->assertSame(1, $s->stats('7d', $now)['previous']['visitors']);
        $this->assertSame('dari 7 hari sebelumnya', $s->stats('7d', $now)['previous']['label']);
        $this->assertSame(1, $s->stats('30d', $now)['previous']['visitors']);
    }

    public function test_guest_mix_per_hour_by_age_and_gender(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 15:00:00');
        $this->guest('2026-11-25 11:10:00', 'anak', 'female');
        $this->guest('2026-11-25 11:20:00', 'dewasa', 'male');
        $this->guest('2026-11-25 13:00:00', 'dewasa', null);
        $this->guest('2026-11-25 13:30:00', 'lansia', null);  // stored before 2026-11-26: counted as adult

        $mix = app(StatsService::class)->stats('today', $now)['mix'];

        $this->assertSame([1, 0], [$mix['age']['anak'][11], $mix['age']['anak'][13]]);
        $this->assertSame([1, 2], [$mix['age']['dewasa'][11], $mix['age']['dewasa'][13]]);
        $this->assertSame(['anak', 'dewasa'], array_keys($mix['age']));
        $this->assertSame([1, 1, 0], [$mix['gender']['male'][11], $mix['gender']['female'][11], $mix['gender']['male'][13]]);
    }

    public function test_service_score_weighs_food_greeting_and_cleaning(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 15:00:00');
        DB::table('table_sessions')->insert([
            // food 15 min (score 75), greeted after 2 min, cleaned in 5 min (100)
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-25 12:00:00', 'greeted_at' => '2026-11-25 12:02:00',
                'food_arrived_at' => '2026-11-25 12:15:00', 'wait_seconds' => 900, 'left_at' => '2026-11-25 13:00:00', 'clean_seconds' => 300],
            // never greeted, left: counts as not greeted. Food 15 min, nothing to clean
            ['table_zone' => 'meja_2', 'seated_at' => '2026-11-25 12:00:00', 'greeted_at' => null,
                'food_arrived_at' => '2026-11-25 12:15:00', 'wait_seconds' => 900, 'left_at' => '2026-11-25 13:00:00', 'clean_seconds' => null],
            // seated 1 min ago, not greeted yet: too early to judge
            ['table_zone' => 'meja_3', 'seated_at' => '2026-11-25 14:59:00', 'greeted_at' => null,
                'food_arrived_at' => null, 'wait_seconds' => null, 'left_at' => null, 'clean_seconds' => null],
        ]);

        $sv = app(StatsService::class)->stats('today', $now)['service'];

        $this->assertSame(75, $sv['food']);
        $this->assertSame(50, $sv['greet']);  // 1 of 2 judged tables greeted within 5 min
        $this->assertSame(100, $sv['clean']);
        $this->assertSame(75, $sv['score']);  // 0.4 * 75 + 0.3 * 50 + 0.3 * 100
    }

    public function test_service_score_skips_parts_without_data_and_food_counts_as_greeted(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 15:00:00');
        DB::table('table_sessions')->insert([  // food after 4 min, no greeting seen: the food itself was the greeting
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-25 12:00:00', 'food_arrived_at' => '2026-11-25 12:04:00', 'wait_seconds' => 240],
        ]);

        $sv = app(StatsService::class)->stats('today', $now)['service'];

        $this->assertSame([100, 100, null, 100], [$sv['food'], $sv['greet'], $sv['clean'], $sv['score']]);
        $this->assertNull(app(StatsService::class)->stats('yesterday', $now)['service']['score']);  // no tables at all
    }

    public function test_food_summary_counts_served_tables_and_fastest_slowest_wait(): void
    {
        $now = CarbonImmutable::parse('2026-11-26 15:00:00');
        DB::table('table_sessions')->insert([
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-26 12:00:00', 'food_arrived_at' => '2026-11-26 12:10:00', 'wait_seconds' => 600],
            ['table_zone' => 'meja_2', 'seated_at' => '2026-11-26 12:00:00', 'food_arrived_at' => '2026-11-26 12:20:00', 'wait_seconds' => 1200],
            ['table_zone' => 'meja_3', 'seated_at' => '2026-11-26 14:50:00', 'food_arrived_at' => null, 'wait_seconds' => null],  // still waiting
        ]);

        $f = app(StatsService::class)->stats('today', $now)['food'];

        $this->assertSame(['served' => 2, 'not_seen' => 1, 'fastest_seconds' => 600.0, 'slowest_seconds' => 1200.0], $f);
    }
}
