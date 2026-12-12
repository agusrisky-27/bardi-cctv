<?php

namespace Tests\Feature;

use App\Services\TelegramBot;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TelegramBotTest extends TestCase
{
    use RefreshDatabase;

    private function live(string $updated, array $tables = [], int $people = 5, ?array $counts = null, int $cam = 1): void
    {
        DB::table('live_status')->updateOrInsert(['id' => $cam], [
            'people_now' => $people, 'count_in' => 0, 'count_out' => 0, 'fps' => 12.5, 'updated_at' => $updated,
            'tables_occupied' => count(array_filter($tables, fn ($t) => $t['status'] !== 'kosong')),
            'tables_waiting_food' => count(array_filter($tables, fn ($t) => $t['status'] === 'menunggu_makanan')),
            'tables_json' => json_encode($tables), 'counts_json' => $counts === null ? null : json_encode($counts),
        ]);
    }

    private function table(string $name, string $status, int $seated): array
    {
        return ['name' => $name, 'area' => 'ruangan', 'status' => $status, 'box' => [0, 0, 1, 1], 'guests' => 2, 'seated_seconds' => $seated];
    }

    private function bot(bool $allReady = true): TelegramBot
    {
        if ($allReady) {  // these tests check the alert logic itself, not which features are still ongoing
            foreach (['R1', 'R6', 'R18', 'R19'] as $code) {
                config(["rcis.features.ruang_makan.$code.ready" => true]);
            }
        }
        config(['services.telegram' => ['food_late_minutes' => 20, 'offline_minutes' => 5, 'open_hour' => 8, 'close_hour' => 17, 'report_at' => '17:30', 'greet_minutes' => 5, 'no_staff_minutes' => 5]]);

        return app(TelegramBot::class);
    }

    public function test_status_shows_live_numbers(): void
    {
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $this->live('2026-11-19 13:59:58', [$this->table('meja_1', 'menunggu_makanan', 300), $this->table('meja_2', 'kosong', 0)]);
        $text = $this->bot()->reply('/status', $now);
        $this->assertStringContainsString('Orang di dalam: 5', $text);
        $this->assertStringContainsString('Meja terisi: 1 dari 2', $text);
        $this->assertStringContainsString('Mesin: online', $text);
    }

    public function test_status_and_rekap_take_a_cctv_number(): void
    {
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $this->live('2026-11-19 13:59:58', [], 5);
        $this->live('2026-11-19 13:59:58', [$this->table('meja_1', 'terisi', 60)], 9, cam: 2);
        DB::table('table_sessions')->insert([
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:00:00', 'party_size' => 2],
            ['camera_id' => 2, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:00:00', 'party_size' => 4],
        ]);
        $bot = $this->bot();
        $this->assertStringContainsString('Orang di dalam: 5', $bot->reply('/status', $now));  // default CCTV 1
        $this->assertStringContainsString('Orang di dalam: 9', $bot->reply('/status 2', $now));
        $this->assertStringContainsString('CCTV 2', $bot->reply('/status 2', $now));
        $this->assertStringContainsString('Pelanggan duduk: 4 orang', $bot->reply('/rekap 2', $now));
        $this->assertStringContainsString('Pelanggan duduk: 6 orang', $bot->reply('/rekap', $now));  // all CCTVs
        $this->assertStringContainsString('Belum ada data', $bot->reply('/status 7', $now));
    }

    public function test_ongoing_features_send_no_alerts(): void
    {
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot(false);
        $late = $this->table('meja_1', 'menunggu_makanan', 30 * 60);
        $this->live('2026-11-19 14:00:00', [$late], 5, ['staff_absent_seconds' => 900]);  // R6, R19 ready; R18 full needs 2 min
        $alerts = $bot->due($now);
        $this->assertCount(2, $alerts);
        $this->assertStringContainsString('menunggu makanan', $alerts[0]);
        $this->assertStringContainsString('tanpa pelayan', $alerts[1]);
        $this->assertStringContainsString('Menunggu makanan', $bot->reply('/status', $now));
        $this->assertStringContainsString('tunggu makanan', $bot->report($now));
        $this->assertStringContainsString('Pelanggan duduk: 0 orang (0 meja terlayani)', $bot->report($now));
    }

    public function test_unknown_command_gets_help(): void
    {
        $this->assertStringContainsString('/status', $this->bot()->reply('halo', CarbonImmutable::now()));
    }

    public function test_late_food_alert_is_sent_once_per_table(): void
    {
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot();
        $this->live('2026-11-19 14:00:00', [$this->table('meja_1', 'menunggu_makanan', 19 * 60), $this->table('meja_9', 'kosong', 0)]);
        $this->assertSame([], $bot->due($now));
        $this->live('2026-11-19 14:01:00', [$this->table('meja_1', 'menunggu_makanan', 21 * 60), $this->table('meja_9', 'kosong', 0)]);
        $alerts = $bot->due($now->addMinute());
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('meja_1', $alerts[0]);
        $this->assertSame([], $bot->due($now->addMinutes(2)));
        $this->assertStringContainsString('meja_1', $bot->reply('/tugas', $now->addMinutes(2)));
        $row = DB::table('alerts')->sole();
        $this->assertSame(['food_late', 'meja_1', 1], [$row->type, $row->zone_name, (int) $row->camera_id]);
    }

    public function test_late_food_alert_for_every_dining_cctv(): void
    {
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        DB::table('cameras')->insert([
            ['id' => 1, 'name' => null, 'location' => 'ruang_makan', 'features' => json_encode(['R6']), 'enabled' => true, 'updated_at' => now()],
            ['id' => 2, 'name' => 'Lantai 2', 'location' => 'ruang_makan', 'features' => json_encode(['R6']), 'enabled' => true, 'updated_at' => now()],
        ]);
        $this->live('2026-11-19 14:00:00', [$this->table('meja_1', 'menunggu_makanan', 21 * 60)]);
        $this->live('2026-11-19 14:00:00', [$this->table('meja_1', 'menunggu_makanan', 25 * 60)], cam: 2);
        $bot = $this->bot();
        $alerts = $bot->due($now);
        $this->assertCount(2, $alerts);  // the same table name on two CCTVs = two tables
        $this->assertStringContainsString('Lantai 2', $alerts[1]);
        $this->assertSame([1, 2], DB::table('alerts')->where('type', 'food_late')->orderBy('camera_id')->pluck('camera_id')->map(fn ($c) => (int) $c)->all());
        $this->assertSame([], $bot->due($now->addMinute()));
        $this->assertStringContainsString('Lantai 2', $bot->reply('/tugas', $now));
    }

    public function test_meja_command_names_the_cctv_when_two_have_that_table(): void
    {
        DB::table('table_sessions')->insert([
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:00:00', 'party_size' => 2],
            ['camera_id' => 2, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:30:00', 'party_size' => 4],
        ]);
        $text = $this->bot()->reply('/meja 1', CarbonImmutable::parse('2026-11-19 14:00:00'));
        $this->assertStringContainsString('CCTV 2', $text);
    }

    public function test_offline_alert_only_during_opening_hours_and_once(): void
    {
        $bot = $this->bot();
        $this->live('2026-11-19 13:50:00');
        $this->assertSame([], $bot->due(CarbonImmutable::parse('2026-11-19 13:55:00')));  // bot just started: engine gets time to write
        $alerts = $bot->due(CarbonImmutable::parse('2026-11-19 14:00:00'));
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('offline', $alerts[0]);
        $this->assertSame([], $bot->due(CarbonImmutable::parse('2026-11-19 14:01:00')));
        $this->live('2026-11-19 14:02:00');
        $this->assertStringContainsString('online', $bot->due(CarbonImmutable::parse('2026-11-19 14:02:05'))[0]);
        // every message sent is also kept for the Peringatan page
        $this->assertSame(['engine_offline', 'engine_online'], DB::table('alerts')->orderBy('id')->pluck('type')->all());
        $this->assertSame('2026-11-19 14:00:00', DB::table('alerts')->value('created_at'));

        $this->live('2026-11-19 20:00:00');  // closed: engine off at night is normal (only the daily report goes out)
        $this->assertStringNotContainsString('offline', implode(' ', $this->bot()->due(CarbonImmutable::parse('2026-11-19 22:00:00'))));
    }

    public function test_offline_alert_for_a_kitchen_cctv_names_it(): void
    {
        config(['rcis.cameras' => 2]);
        DB::table('cameras')->insert(['id' => 2, 'location' => 'dapur', 'features' => '["D1"]', 'updated_at' => now()]);
        $bot = $this->bot();
        $this->live('2026-11-19 14:00:00');  // CCTV 1 engine writes, CCTV 2 never wrote
        $bot->due(CarbonImmutable::parse('2026-11-19 13:55:00'));
        $alerts = $bot->due(CarbonImmutable::parse('2026-11-19 14:01:00'));
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('CCTV 2', $alerts[0]);
        $this->assertSame([], $bot->due(CarbonImmutable::parse('2026-11-19 14:02:00')));  // once per offline spell
    }

    public function test_demo_does_not_report_paused_cctvs_as_offline(): void
    {
        $switch = tempnam(sys_get_temp_dir(), 'demo_active');
        file_put_contents($switch, '1');  // demo: only CCTV 1 runs, CCTV 2 is paused on purpose (hemat panas)
        config(['rcis.cameras' => 2, 'rcis.demo' => true, 'rcis.demo_switch_file' => $switch]);
        DB::table('cameras')->insert(['id' => 2, 'location' => 'dapur', 'features' => '["D1"]', 'updated_at' => now()]);
        $bot = $this->bot();
        $this->live('2026-11-19 13:50:00');  // CCTV 1 (the one running) really stopped writing
        $bot->due(CarbonImmutable::parse('2026-11-19 13:55:00'));
        $alerts = $bot->due(CarbonImmutable::parse('2026-11-19 14:01:00'));
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('CCTV 1', $alerts[0]);

        file_put_contents($switch, '2');  // CCTV 2 clicked: its old live row is not "offline" while it resumes
        touch($switch, CarbonImmutable::parse('2026-11-19 14:02:00')->getTimestamp());
        $alerts = $bot->due(CarbonImmutable::parse('2026-11-19 14:02:05'));
        unlink($switch);
        $this->assertStringNotContainsString('CCTV 2', implode(' ', $alerts));
    }

    public function test_demo_does_not_judge_a_paused_dining_cctv_from_its_frozen_live_row(): void
    {
        // demo 12 Des: CCTV 2 paused while all its tables were taken -> "penuh" sent 2 minutes later from frozen data
        $switch = tempnam(sys_get_temp_dir(), 'demo_active');
        file_put_contents($switch, '1');
        touch($switch, CarbonImmutable::parse('2026-11-19 13:00:00')->getTimestamp());
        config(['rcis.cameras' => 2, 'rcis.demo' => true, 'rcis.demo_switch_file' => $switch]);
        DB::table('cameras')->insert(['id' => 2, 'location' => 'ruang_makan', 'features' => '["R18"]', 'enabled' => true, 'updated_at' => now()]);
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot();
        $this->live('2026-11-19 14:00:00', [], 3, null, 1);
        $this->live('2026-11-19 13:59:00', [$this->table('meja_1', 'terisi', 600)], 3, null, 2);
        $bot->due($now);
        $alerts = $bot->due($now->addMinutes(3));
        unlink($switch);
        $this->assertSame([], $alerts);
    }

    public function test_daily_report_is_sent_once_after_report_time(): void
    {
        DB::table('visits')->insert(['track_id' => 1, 'entered_at' => '2026-11-19 12:10:00', 'exited_at' => '2026-11-19 12:50:00',
            'total_seconds' => 2400, 'role' => 'customer']);
        DB::table('table_sessions')->insert(['table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:12:00', 'party_size' => 1]);
        $this->live('2026-11-19 17:29:00');
        $bot = $this->bot();
        $this->assertSame([], $bot->due(CarbonImmutable::parse('2026-11-19 17:29:00')));
        $report = $bot->due(CarbonImmutable::parse('2026-11-19 17:31:00'));
        $this->assertCount(1, $report);
        $this->assertStringContainsString('Pengunjung: 1', $report[0]);
        $this->assertStringContainsString('12:00', $report[0]);
        $this->assertSame([], $bot->due(CarbonImmutable::parse('2026-11-19 17:40:00')));
    }

    public function test_daily_report_has_visitors_and_no_service_score(): void
    {
        DB::table('table_sessions')->insert(['table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:00:00',
            'food_arrived_at' => '2026-11-19 12:15:00', 'wait_seconds' => 900, 'left_at' => '2026-11-19 13:00:00']);

        $report = $this->bot()->report(CarbonImmutable::parse('2026-11-19 17:31:00'));

        $this->assertStringNotContainsString('Skor layanan', $report);  // dropped 2026-12-02: visitors count instead
        $this->assertStringContainsString('Pengunjung:', $report);
    }

    public function test_meja_command_lists_today_sessions(): void
    {
        DB::table('table_sessions')->insert(['table_zone' => 'meja_2', 'seated_at' => '2026-11-19 12:02:00',
            'food_arrived_at' => '2026-11-19 12:17:00', 'wait_seconds' => 900, 'left_at' => '2026-11-19 13:15:00', 'party_size' => 3]);
        $text = $this->bot()->reply('/meja 2', CarbonImmutable::parse('2026-11-19 14:00:00'));
        $this->assertStringContainsString('12:02', $text);
        $this->assertStringContainsString('15 mnt', $text);
        $this->assertStringContainsString('3 orang', $text);
    }

    public function test_bersih_lists_tables_wiped_today_and_missed_windows(): void
    {
        DB::table('cleaning_events')->insert([
            ['schedule' => 'Bersih pagi', 'table_zone' => 'meja_2', 'started_at' => '2026-11-19 06:40:00', 'ended_at' => '2026-11-19 06:41:30'],
            ['schedule' => 'Bersih pagi', 'table_zone' => 'meja_1', 'started_at' => '2026-11-18 06:40:00', 'ended_at' => '2026-11-18 06:41:00'],
        ]);
        DB::table('alerts')->insert(['type' => 'cleaning_missed', 'zone_name' => 'Bersih malam', 'created_at' => '2026-11-19 01:00:00']);
        $text = $this->bot()->reply('/bersih', CarbonImmutable::parse('2026-11-19 09:00:00'));
        $this->assertStringContainsString('Meja 2', $text);
        $this->assertStringContainsString('06:40', $text);
        $this->assertStringNotContainsString('Meja 1', $text);  // yesterday
        $this->assertStringContainsString('Bersih malam', $text);
        $this->assertStringContainsString('/bersih', $this->bot()->reply('/bantuan', CarbonImmutable::now()));
    }

    public function test_mute_stops_alerts(): void
    {
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot();
        $this->live('2026-11-19 14:00:00', [$this->table('meja_1', 'menunggu_makanan', 25 * 60), $this->table('meja_9', 'kosong', 0)]);
        $this->assertStringContainsString('30 menit', $bot->reply('/diam', $now));
        $this->assertSame([], $bot->due($now->addMinute()));
        $this->live('2026-11-19 14:31:00', [$this->table('meja_1', 'menunggu_makanan', 56 * 60), $this->table('meja_9', 'kosong', 0)]);
        $this->assertCount(1, $bot->due($now->addMinutes(31)));
    }
    public function test_restaurant_full_alert_once_per_full_spell(): void
    {
        // R18: every table taken for 2 minutes (a guest standing up for a moment is not "free")
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot();
        $full = [$this->table('meja_1', 'terisi', 60), $this->table('meja_2', 'menunggu_makanan', 60)];
        $this->live('2026-11-19 14:00:00', $full);
        $this->assertSame([], $bot->due($now));
        $this->live('2026-11-19 14:02:00', $full);
        $alerts = $bot->due($now->addMinutes(2));
        $this->assertSame(['🈵 CCTV 1 penuh: 2 dari 2 meja terisi.'], $alerts);
        $this->assertSame([], $bot->due($now->addMinutes(3)));
        $this->live('2026-11-19 14:04:00', [$this->table('meja_1', 'terisi', 180), $this->table('meja_2', 'kosong', 0)]);
        $this->assertSame([], $bot->due($now->addMinutes(4)));
        $this->live('2026-11-19 14:05:00', $full);
        $this->assertSame([], $bot->due($now->addMinutes(5)));  // full again: wait 2 minutes again
        $this->live('2026-11-19 14:07:00', $full);
        $this->assertCount(1, $bot->due($now->addMinutes(7)));
    }

    public function test_full_and_no_staff_are_per_dining_cctv_with_its_name(): void
    {
        // e.g. CCTV 1 = "Floor A", CCTV 2 = second dining room: each one alerts on its own, by name, kept for Peringatan
        DB::table('cameras')->insert([
            ['id' => 1, 'name' => 'Floor A', 'location' => 'ruang_makan', 'features' => json_encode(['R18', 'R19']), 'enabled' => true, 'updated_at' => now()],
            ['id' => 2, 'name' => null, 'location' => 'ruang_makan', 'features' => json_encode(['R18', 'R19']), 'enabled' => true, 'updated_at' => now()],
            ['id' => 3, 'name' => 'Teras', 'location' => 'ruang_makan', 'features' => json_encode(['R4']), 'enabled' => true, 'updated_at' => now()],
        ]);
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot();
        $full = [$this->table('meja_1', 'terisi', 600)];
        $half = [$this->table('meja_1', 'terisi', 600), $this->table('meja_2', 'kosong', 0)];
        foreach (['14:00:00', '14:03:00'] as $i => $at) {
            $this->live("2026-11-19 $at", $full, 3, ['staff_absent_seconds' => 0], 1);
            $this->live("2026-11-19 $at", $half, 3, ['staff_absent_seconds' => $i ? 400 : 100], 2);
            $this->live("2026-11-19 $at", $full, 3, ['staff_absent_seconds' => 900], 3);  // R18/R19 not ticked
            $alerts = $bot->due($now->addMinutes(3 * $i));
        }
        sort($alerts);
        $this->assertSame(['🈵 Floor A penuh: 1 dari 1 meja terisi.', '🧑‍🍳 CCTV 2 tanpa pelayan 6 menit, padahal ada tamu duduk.'], $alerts);
        $this->assertSame([[1, 'restaurant_full'], [2, 'no_staff']],
            DB::table('alerts')->orderBy('camera_id')->get()->map(fn ($a) => [(int) $a->camera_id, $a->type])->all());
    }

    public function test_dining_room_without_staff_alert_once(): void
    {
        // R19: guests seated and no staff in view for no_staff_minutes (engine counts_json staff_absent_seconds)
        $now = CarbonImmutable::parse('2026-11-19 14:00:00');
        $bot = $this->bot();
        $tables = [$this->table('meja_1', 'terisi', 600), $this->table('meja_9', 'kosong', 0)];
        $this->live('2026-11-19 14:00:00', $tables, 3, ['staff_now' => 0, 'staff_absent_seconds' => 200]);
        $this->assertSame([], $bot->due($now));
        $this->live('2026-11-19 14:02:00', $tables, 3, ['staff_now' => 0, 'staff_absent_seconds' => 320]);
        $alerts = $bot->due($now->addMinutes(2));
        $this->assertCount(1, $alerts);
        $this->assertStringContainsString('tanpa pelayan', $alerts[0]);
        $this->assertSame([], $bot->due($now->addMinutes(3)));
        $this->live('2026-11-19 14:04:00', $tables, 3, ['staff_now' => 1, 'staff_absent_seconds' => 0]);
        $this->assertSame([], $bot->due($now->addMinutes(4)));
        $this->live('2026-11-19 14:10:00', $tables, 3, ['staff_now' => 0, 'staff_absent_seconds' => 360]);
        $this->assertCount(1, $bot->due($now->addMinutes(10)));
    }
}
