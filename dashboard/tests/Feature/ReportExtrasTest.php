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

    private function seated(string $at): void
    {
        DB::table('table_sessions')->insert(['table_zone' => 'meja_9', 'seated_at' => $at, 'party_size' => 1]);
    }

    public function test_today_is_compared_with_the_same_weekday_last_week_up_to_the_same_time(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 12:00:00');  // Wednesday noon
        $this->seated('2026-11-25 10:00:00');
        $this->seated('2026-11-25 11:00:00');
        $this->seated('2026-11-25 11:30:00');
        $this->seated('2026-11-18 10:00:00');  // last Wednesday, before noon: counted
        $this->seated('2026-11-18 13:00:00');  // last Wednesday after noon: today has not got there yet
        $this->seated('2026-11-24 10:00:00');  // yesterday: not the same weekday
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
        $this->seated('2026-11-17 10:00:00');  // 8 days ago: in the 7 days before the last 7
        $this->seated('2026-10-20 10:00:00');  // 36 days ago: in the 30 days before the last 30
        $s = app(StatsService::class);

        $this->assertSame(1, $s->stats('7d', $now)['previous']['visitors']);
        $this->assertSame('dari 7 hari sebelumnya', $s->stats('7d', $now)['previous']['label']);
        $this->assertSame(1, $s->stats('30d', $now)['previous']['visitors']);
    }

    public function test_guest_mix_per_hour_by_age_and_gender(): void
    {
        $now = CarbonImmutable::parse('2026-11-25 15:00:00');
        // per table session (issue #10), by the time the group sat down
        DB::table('table_sessions')->insert([
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-25 11:10:00', 'party_size' => 2, 'composition' => '{"anak":1,"dewasa":1,"female":1,"male":1}'],
            ['table_zone' => 'meja_2', 'seated_at' => '2026-11-25 13:00:00', 'party_size' => 2, 'composition' => '{"dewasa":1,"lansia":1}'],  // lansia = adult
        ]);

        $mix = app(StatsService::class)->stats('today', $now)['mix'];

        $this->assertSame([1, 0], [$mix['age']['anak'][11], $mix['age']['anak'][13]]);
        $this->assertSame([1, 2], [$mix['age']['dewasa'][11], $mix['age']['dewasa'][13]]);
        $this->assertSame(['anak', 'dewasa'], array_keys($mix['age']));
        $this->assertSame([1, 1, 0], [$mix['gender']['male'][11], $mix['gender']['female'][11], $mix['gender']['male'][13]]);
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
