<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\User;
use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private function visit(string $in, string $out, ?string $gender = null, string $role = 'customer', string $side = 'kiri'): void
    {
        DB::table('visits')->insert([
            'track_id' => 1, 'entered_at' => $in, 'exited_at' => $out, 'entry_side' => $side, 'gender_est' => $gender,
            'total_seconds' => CarbonImmutable::parse($out)->diffInSeconds(CarbonImmutable::parse($in), true), 'role' => $role,
        ]);
    }

    public function test_same_table_name_on_two_cctvs_counts_as_two_tables_when_all_cctvs_are_shown(): void
    {
        DB::table('table_sessions')->insert([
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:00:00', 'party_size' => 2],
            ['camera_id' => 2, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-19 12:30:00', 'party_size' => 4],
        ]);
        $s = app(StatsService::class)->stats('today', CarbonImmutable::parse('2026-11-19 14:00:00'));
        $this->assertSame(1.0, $s['table_use']);  // 2 sessions over 2 real tables
        $this->assertCount(2, $s['tables']);
        $one = app(StatsService::class)->stats('today', CarbonImmutable::parse('2026-11-19 14:00:00'), null, 2);
        $this->assertSame('meja_1', $one['tables'][0]['table']);  // one CCTV: plain name, links to its history
    }

    public function test_guest_is_sent_to_login_and_cannot_read_stats(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->getJson('/stats')->assertUnauthorized();
    }

    public function test_login_with_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'bos@resto.test', 'password' => 'rahasia123']);
        $this->post('/login', ['email' => 'bos@resto.test', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_petugas_sees_dashboard_but_not_user_management(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $this->camera(1, 'ruang_makan', ['R4']);
        $this->actingAs($petugas)->get('/')->assertOk()->assertSee('Denah meja');
        $this->actingAs($petugas)->get('/users')->assertForbidden();
    }

    public function test_admin_creates_and_deletes_accounts_but_not_itself(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/users', [
            'name' => 'Petugas 1', 'email' => 'p1@resto.test', 'password' => 'password123', 'role' => 'petugas',
        ])->assertSessionHasNoErrors();
        $p1 = User::where('email', 'p1@resto.test')->firstOrFail();
        $this->assertSame('petugas', $p1->role);
        $this->actingAs($admin)->delete("/users/{$p1->id}")->assertRedirect();
        $this->assertModelMissing($p1);
        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertStatus(422);
    }

    private function tableSession(string $seated, ?string $left, int $party, string $area, ?float $wait, string $table = 'meja_1'): void
    {
        DB::table('table_sessions')->insert([
            'table_zone' => $table, 'seated_at' => $seated, 'left_at' => $left, 'party_size' => $party,
            'area' => $area, 'wait_seconds' => $wait,
        ]);
    }

    public function test_stats_count_visits_peak_gender_and_in_out(): void
    {
        $now = CarbonImmutable::parse('2026-11-09 15:00:00');
        $this->visit('2026-11-09 08:00:00', '2026-11-09 09:00:00', 'male');
        $this->visit('2026-11-09 08:30:00', '2026-11-09 08:40:00', 'female', side: 'depan');
        $this->visit('2026-11-09 10:00:00', '2026-11-09 11:00:00', 'male'); // same person back: new visit
        $this->visit('2026-11-09 08:00:00', '2026-11-09 12:00:00', role: 'staff'); // never counted
        $this->visit('2026-11-08 10:00:00', '2026-11-08 10:05:00');
        // gender per table session (issue #10): the guest who came back is not counted twice
        DB::table('table_sessions')->insert([
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-09 08:05:00', 'left_at' => '2026-11-09 09:00:00', 'party_size' => 2, 'composition' => '{"male":1,"female":1}'],
            ['table_zone' => 'meja_2', 'seated_at' => '2026-11-09 10:05:00', 'left_at' => '2026-11-09 11:00:00', 'party_size' => 1, 'composition' => '{"male":1}'],
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-08 10:01:00', 'left_at' => '2026-11-08 10:05:00', 'party_size' => 1, 'composition' => null],
        ]);

        $s = app(StatsService::class)->stats('today', $now);

        $this->assertSame(3, $s['visitors']);
        $this->assertSame(2, $s['peak_people']); // 08:30-08:40 two people at once
        $this->assertSame(['male' => 2, 'female' => 1, 'unknown' => 0], $s['gender']);  // 3 seated guests
        $this->assertSame(2, $s['series']['in'][8]);
        $this->assertSame([0, 2, 0, 1], array_slice($s['series']['out'], 8, 4)); // guests leaving their table: 09:00, 11:00
        $this->assertSame(['kiri' => 2, 'depan' => 1], $s['entry_sides']->all());
        $this->assertArrayNotHasKey('laptop', $s);
        $this->assertSame(1, app(StatsService::class)->stats('yesterday', $now)['visitors']);
        $this->assertSame(4, app(StatsService::class)->stats('7d', $now)['visitors']);
    }

    public function test_guests_are_counted_at_the_door_once_a_door_line_exists(): void
    {
        $now = CarbonImmutable::parse('2026-11-09 15:00:00');
        foreach (range(1, 10) as $i) {  // ten track pieces (ID switches) of fewer people
            $this->visit('2026-11-09 12:00:00', '2026-11-09 12:00:20');
        }
        $this->tableSession('2026-11-09 12:01:00', '2026-11-09 12:40:00', 3, 'ruangan', null);
        $s = app(StatsService::class)->stats('today', $now);
        $this->assertSame('duduk', $s['visitors_source']);  // no door line: guests seated at tables, not track pieces
        $this->assertSame(3, $s['visitors']);
        $this->assertSame(3, $s['series']['in'][12]);
        DB::table('line_crossings')->insert([
            ['track_id' => 1, 'direction' => 'in', 'role' => 'customer', 'door' => 'pintu', 'crossed_at' => '2026-11-09 12:00:00'],
            ['track_id' => 2, 'direction' => 'in', 'role' => 'customer', 'door' => 'pintu', 'crossed_at' => '2026-11-09 12:01:00'],
            ['track_id' => 3, 'direction' => 'in', 'role' => 'staff', 'door' => 'pintu', 'crossed_at' => '2026-11-09 12:02:00'],
            ['track_id' => 1, 'direction' => 'out', 'role' => 'customer', 'door' => 'pintu', 'crossed_at' => '2026-11-09 13:10:00'],
        ]);

        $s = app(StatsService::class)->stats('today', $now);

        $this->assertSame(2, $s['visitors']);
        $this->assertSame('pintu', $s['visitors_source']);
        $this->assertSame(2, $s['series']['in'][12]);
        $this->assertSame(1, $s['series']['out'][13]);
    }

    public function test_stats_groups_areas_doors_and_waits(): void
    {
        $now = CarbonImmutable::parse('2026-11-09 15:00:00');
        $this->tableSession('2026-11-09 12:00:00', '2026-11-09 12:30:00', 1, 'depan-kiri', 600);
        $this->tableSession('2026-11-09 12:10:00', '2026-11-09 13:10:00', 2, 'depan-kiri', 900);
        $this->tableSession('2026-11-09 12:20:00', '2026-11-09 13:00:00', 4, 'ruangan', null);
        $this->tableSession('2026-11-09 13:00:00', null, 6, 'ruangan', null); // still seated: no duration yet
        $this->tableSession('2026-11-08 12:00:00', '2026-11-08 13:00:00', 3, 'ruangan', 300); // yesterday
        DB::table('line_crossings')->insert([
            ['track_id' => 1, 'direction' => 'in', 'door' => 'pintu_depan', 'crossed_at' => '2026-11-09 12:00:00'],
            ['track_id' => 1, 'direction' => 'out', 'door' => 'pintu_depan', 'crossed_at' => '2026-11-09 12:30:00'],
            ['track_id' => 2, 'direction' => 'in', 'door' => 'pintu_samping', 'crossed_at' => '2026-11-09 12:05:00'],
        ]);

        $s = app(StatsService::class)->stats('today', $now);

        // user 2026-11-28: 3 or more people at one table = rombongan (no separate 3-4 / 5+ groups)
        $this->assertSame(['sendiri' => 1, 'berdua' => 1, 'rombongan' => 2, 'total' => 4], $s['groups']);
        $this->assertSame('depan-kiri', $s['areas'][0]['area']);
        $this->assertSame(2, $s['areas'][0]['sessions']);
        $this->assertEqualsWithDelta(2700.0, $s['areas'][0]['avg_seated_seconds'], 0.01);
        $this->assertEqualsWithDelta(750.0, $s['areas'][0]['avg_wait_seconds'], 0.01);
        $this->assertNull($s['areas'][1]['avg_wait_seconds']);
        $this->assertEqualsWithDelta(600.0, $s['wait_by_group']['sendiri'], 0.01);
        $this->assertNull($s['wait_by_group']['rombongan']);
        $this->assertSame([['door' => 'pintu_depan', 'in' => 1, 'out' => 1], ['door' => 'pintu_samping', 'in' => 1, 'out' => 0]],
            $s['doors']->all());
        $this->assertEqualsWithDelta(750.0, $s['avg_food_wait_seconds'], 0.01);
    }

    public function test_stats_count_seated_customers_parties_per_hour_and_last_week(): void
    {
        // 'Pelanggan' = people who sat at a table (user 2026-11-28): the restaurant notes people per order, and a
        // guest walking in and out (phone forgotten) is not a new customer
        $now = CarbonImmutable::parse('2026-11-09 15:00:00');
        $this->tableSession('2026-11-09 12:00:00', '2026-11-09 12:30:00', 4, 'ruangan', null, 'meja_1');
        $this->tableSession('2026-11-09 12:40:00', '2026-11-09 13:30:00', 3, 'ruangan', null, 'meja_2');
        $this->tableSession('2026-11-09 13:05:00', null, 2, 'ruangan', null, 'meja_1');  // still eating: counts already
        $this->tableSession('2026-11-02 12:00:00', '2026-11-02 12:50:00', 5, 'ruangan', null, 'meja_1');  // a week ago
        $s = app(StatsService::class)->stats('today', $now);
        $this->assertSame(9, $s['customers']);
        $this->assertSame(3, $s['parties']);
        $this->assertSame(1.5, $s['table_use']);  // 3 parties on 2 tables
        $this->assertSame(7, $s['seated_series']['people'][12]);
        $this->assertSame(2, $s['seated_series']['parties'][12]);
        $this->assertSame(1, $s['seated_series']['parties'][13]);
        $this->assertSame(['table' => 'meja_2', 'seated_at' => '2026-11-09 12:40:00', 'left_at' => '2026-11-09 13:30:00', 'party' => 3],
            $s['session_list'][1]);
        $this->assertSame(5, $s['previous']['customers']);
        $this->assertSame(1, $s['previous']['parties']);
        // the same plain sentences on Laporan and in the PDF, each checkable below it
        $this->assertSame(12, $s['insights'][0]['bucket']);
        $this->assertStringContainsString('jam 12:00–13:00: <b>2 meja terlayani, 7 orang</b>', $s['insights'][0]['html']);
        $this->assertStringContainsString('<b>3 orang atau lebih</b>: 2 dari 3 meja terlayani.', $s['insights'][1]['html']);  // no % (user 2026-12-03)
        $this->assertSame(['peak', 'group'], array_column(array_slice($s['insights'], 0, 2), 'kind'));  // no 'compared with last week' card (user 2026-12-03)
        $this->assertSame(['12:00–13:00', '3 orang atau lebih'], array_column(array_slice($s['insights'], 0, 2), 'big'));
        $this->assertStringContainsString('Data masih sedikit (3 meja terlayani)', end($s['insights'])['html']);
    }

    public function test_pdf_report_is_a_tidy_document_with_tables_of_ready_features(): void
    {
        $this->camera(1, 'ruang_makan', ['R2', 'R4', 'R6', 'R7', 'R11', 'R14']);  // R14 still ongoing
        $at = now()->toImmutable()->startOfDay()->addHours(12);
        $this->tableSession($at->format('Y-m-d H:i:s'), $at->addMinutes(45)->format('Y-m-d H:i:s'), 3, 'ruangan', 600, 'meja_4');
        $this->actingAs(User::factory()->create())->get('/laporan/pdf?range=today')->assertOk()
            ->assertSee('Laporan Ruang Makan')->assertSee('Ringkasan')->assertDontSee('Minggu lalu')
            ->assertSee('Rata-rata pesanan datang')
            ->assertSee('Tabel per jam')->assertSee('12:00–13:00')->assertSee('Daftar meja terlayani')->assertSee('Meja 4')
            ->assertSee('Cara menghitung')->assertSee('window.print', false)
            ->assertDontSee('meja dibersihkan');  // ongoing feature stays out
        $this->actingAs(User::factory()->create())->get('/laporan')->assertSee(route('report.pdf'), false);
    }

    public function test_stats_per_table_busiest_first(): void
    {
        $now = CarbonImmutable::parse('2026-11-09 15:00:00');
        $this->tableSession('2026-11-09 12:00:00', '2026-11-09 12:30:00', 2, 'ruangan', 600, 'meja_2');
        $this->tableSession('2026-11-09 13:00:00', '2026-11-09 14:00:00', 3, 'ruangan', 300, 'meja_2');
        $this->tableSession('2026-11-09 14:30:00', null, 1, 'ruangan', null, 'meja_2'); // still seated: counted, no duration
        $this->tableSession('2026-11-09 12:00:00', '2026-11-09 12:20:00', 1, 'ruangan', 900, 'meja_10');

        $t = app(StatsService::class)->stats('today', $now)['tables'];

        $this->assertSame(['meja_2', 'meja_10'], $t->pluck('table')->all());
        $this->assertSame(3, $t[0]['sessions']);
        $this->assertEqualsWithDelta(2700.0, $t[0]['avg_seated_seconds'], 0.01);
        $this->assertEqualsWithDelta(450.0, $t[0]['avg_wait_seconds'], 0.01);
        // all finished sessions: 30, 60 and 20 minutes
        $this->assertEqualsWithDelta(2200.0, app(StatsService::class)->stats('today', $now)['avg_seated_seconds'], 0.01);
    }

    public function test_stats_without_table_sessions(): void
    {
        $s = app(StatsService::class)->stats('today');
        $this->assertSame(0, $s['groups']['total']);
        $this->assertSame([], $s['areas']->all());
        $this->assertSame([], $s['doors']->all());
        $this->actingAs(User::factory()->create())->getJson('/stats?range=30d')->assertOk();
    }

    public function test_live_is_unavailable_when_engine_is_stale(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/live')->assertJson(['available' => false]);
        DB::table('live_status')->insert(['id' => 1, 'people_now' => 3, 'tables_occupied' => 2, 'tables_waiting_food' => 1,
            'counts_json' => json_encode(['staff_now' => 1]), 'updated_at' => now()]);
        $this->actingAs($user)->getJson('/live')->assertJson([
            'available' => true, 'people_now' => 3, 'guests_now' => 2, 'counts' => ['staff_now' => 1, 'guests_now' => 2],
            'tables_occupied' => 2, 'tables_waiting_food' => 1,
        ]);
        DB::table('live_status')->update(['updated_at' => now()->subMinutes(5)]);
        $this->actingAs($user)->getJson('/live')->assertJson(['available' => false]);
    }

    public function test_live_gives_table_list_for_floor_plan(): void
    {
        $user = User::factory()->create();
        $tables = [['name' => 'meja_1', 'area' => 'ruangan', 'status' => 'terisi', 'box' => [0.1, 0.5, 0.3, 0.7],
            'guests' => 2, 'seated_seconds' => 120]];
        DB::table('live_status')->insert(['id' => 1, 'people_now' => 2, 'updated_at' => now(), 'tables_json' => json_encode($tables)]);
        $this->actingAs($user)->getJson('/live')->assertJson(['tables' => $tables]);
        DB::table('live_status')->update(['tables_json' => null]); // engine before this version
        $this->actingAs($user)->getJson('/live')->assertJson(['tables' => []]);
    }

    public function test_report_page_for_every_role(): void
    {
        $this->get('/laporan')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'petugas']))->get('/laporan')
            ->assertOk()->assertSee('Yang perlu diketahui')->assertSee('Meja dan riwayatnya');
    }

    public function test_table_history_lists_sessions_of_the_range(): void
    {
        $user = User::factory()->create();
        $today = now()->startOfDay();
        $this->tableSession($today->copy()->addHours(12)->format('Y-m-d H:i:s'), $today->copy()->addHours(13)->format('Y-m-d H:i:s'), 3, 'ruangan', 900);
        $this->tableSession($today->copy()->addHours(14)->format('Y-m-d H:i:s'), null, 2, 'ruangan', null);
        $this->tableSession($today->copy()->addHours(12)->format('Y-m-d H:i:s'), null, 1, 'ruangan', null, 'meja_2'); // other table
        $this->tableSession($today->copy()->subDay()->addHours(12)->format('Y-m-d H:i:s'), null, 1, 'ruangan', null); // yesterday

        $rows = $this->actingAs($user)->getJson('/meja/meja_1?range=today')->assertOk()->json('sessions');

        $this->assertCount(2, $rows);
        $this->assertSame($today->copy()->addHours(12)->format('Y-m-d H:i:s'), $rows[0]['seated_at']);
        $this->assertEqualsWithDelta(900.0, $rows[0]['wait_seconds'], 0.01);
        $this->assertSame(3, $rows[0]['party_size']);
        $this->assertNull($rows[1]['left_at']); // still seated
    }

    public function test_live_tells_when_food_counts_as_late(): void
    {
        config(['services.telegram.food_late_minutes' => 25]);
        $this->actingAs(User::factory()->create())->getJson('/live')->assertJson(['food_late_minutes' => 25]);
    }

    public function test_kitchen_sample_video_for_logged_in_users_only(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'dapur').'.mp4';
        file_put_contents($file, 'fake-mp4');
        config(['rcis.kitchen_video' => $file, 'rcis.engine_url' => '']);  // no engine yet: the sample clip stands in
        $this->get('/media/dapur')->assertRedirect('/login');
        $user = User::factory()->create();
        $this->actingAs($user)->get('/media/dapur')->assertOk()->assertHeader('content-type', 'video/mp4');
        $this->camera(2, 'dapur', ['D1']);
        $this->actingAs($user)->get('/')->assertSee('CCTV 2')->assertDontSee('CCTV 3')->assertSee(route('kitchen-video'));
        // demo / real kitchen engine set: no cafe sample first (user 29 Nov: "2 videos", one then another)
        config(['rcis.engine_url' => 'http://127.0.0.1:8000']);
        $this->actingAs($user)->get('/?cam=2')->assertDontSee(route('kitchen-video'))->assertSee('Menunggu mesin analitik');
        unlink($file);
        $this->actingAs($user)->get('/media/dapur')->assertNotFound();
    }

    public function test_seeder_needs_admin_credentials_from_env(): void
    {
        $env = ['ADMIN_EMAIL' => 'bos@resto.test', 'ADMIN_PASSWORD' => 'rahasia123'];
        $old = array_map(fn ($k) => $_SERVER[$k] ?? null, array_keys($env));
        foreach ($env as $k => $v) {
            $_SERVER[$k] = $_ENV[$k] = $v; // .env may hold empty values that win over putenv
        }
        try {
            $this->seed();
        } finally {
            foreach (array_keys($env) as $i => $k) {
                $_SERVER[$k] = $_ENV[$k] = $old[$i];
            }
        }
        $this->assertTrue(User::where('email', 'bos@resto.test')->firstOrFail()->isAdmin());
    }

    public function test_export_csv_has_summary_and_visits(): void
    {
        $user = User::factory()->create();
        $this->tableSession(now()->startOfDay()->addHours(8)->format('Y-m-d H:i:s'), null, 2, 'ruangan', 600, '=meja');

        $this->ready('R6', 'R28');  // every section on: this test checks the format
        $this->camera(1, 'ruang_makan', ['R2', 'R4', 'R6', 'R7', 'R11', 'R28']);
        $res = $this->actingAs($user)->get('/export?range=today');
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=meja;", $csv); // formula injection neutralised
        $this->assertStringNotContainsString('Kunjungan (orang masuk)', $csv);  // R1 removed 2026-12-01
        $this->assertStringContainsString('"Jumlah orang per meja";"Meja terlayani"', $csv);
        $this->assertStringContainsString('"2 orang";1', $csv);
        $this->assertStringContainsString('ruangan;1;-;10,0', $csv); // still seated: no duration yet, plain dash
        $this->actingAs($user)->get('/export?range=999d')->assertSessionHasErrors('range');
    }

    public function test_export_has_seated_customers_and_only_ready_features(): void
    {
        // same rule as the pages: only what is ready, plus the parties behind the numbers
        $this->camera(1, 'ruang_makan', ['R2', 'R4', 'R6', 'R7', 'R11', 'R14', 'R28']);  // R14 still ongoing
        $at = now()->toImmutable()->startOfDay()->addHours(12);
        $this->tableSession($at->format('Y-m-d H:i:s'), $at->addMinutes(45)->format('Y-m-d H:i:s'), 3, 'ruangan', 600, 'meja_4');
        $this->visit($at->format('Y-m-d H:i:s'), $at->addHour()->format('Y-m-d H:i:s'), 'male');
        DB::table('table_sessions')->where('table_zone', 'meja_4')->update(['composition' => '{"male":1}']);  // per session (#10)
        $csv = $this->actingAs(User::factory()->create())->get('/export?range=today')->streamedContent();
        $this->assertStringContainsString('"Pelanggan duduk";3', $csv);
        $this->assertStringContainsString('"Meja terlayani";1', $csv);
        $this->assertStringContainsString('"3 orang atau lebih";1', $csv);  // 3 people at one table
        $this->assertStringContainsString('"Daftar meja terlayani: meja";Duduk;Pergi;Orang;"Lama (menit)"', $csv);
        $this->assertStringContainsString('meja_4;"'.$at->format('Y-m-d H:i:s').'";"'.$at->addMinutes(45)->format('Y-m-d H:i:s').'";3;45,0', $csv);
        $this->assertStringContainsString('Laki-laki;1', $csv);
        $this->assertStringContainsString('"Rata-rata tunggu pesanan (menit)";10,0', $csv);
        $this->assertStringNotContainsString('meja dibersihkan', $csv);  // R14 ongoing
        $this->assertStringNotContainsString('Piring keluar', $csv);   // no kitchen CCTV
    }

    public function test_live_gives_signed_engine_link_only_with_secret(): void
    {
        $user = User::factory()->create();
        config(['rcis.engine_secret' => '']);
        $this->assertSame('', $this->actingAs($user)->getJson('/live')->json('engine_query'));

        config(['rcis.engine_secret' => 'rahasia']);
        parse_str($this->actingAs($user)->getJson('/live')->json('engine_query'), $q);
        $this->assertGreaterThan(time(), (int) $q['exp']);
        $this->assertSame(hash_hmac('sha256', $q['exp'], 'rahasia'), $q['sig']); // checked by sign() in src/rcis/web
    }

    /** Mark ongoing features ready: the test checks how they look once they reach 80-100%. */
    private function ready(string ...$codes): void
    {
        foreach ($codes as $code) {
            foreach (config('rcis.features') as $loc => $features) {
                if (isset($features[$code])) config(["rcis.features.$loc.$code.ready" => true]);
            }
        }
    }

    private function camera(int $id, string $location, array $features): void
    {
        DB::table('cameras')->insert(['id' => $id, 'location' => $location, 'features' => json_encode($features), 'updated_at' => now()]);
    }

    public function test_dining_room_tab_shows_staff_now_and_seated_customers_today_but_no_guest_mix(): void
    {
        $this->ready('R28', 'R19');
        $this->camera(1, 'ruang_makan', ['R2', 'R4', 'R1', 'R11', 'R28', 'R7']);
        $this->actingAs(User::factory()->create())->get('/')->assertOk()
            ->assertSee('data-live="guests_now"', false)             // tamu di ruangan (R2 + R19)
            ->assertSee('data-live="staff_now"', false)              // pelayan di ruangan (R2 + R19)
            ->assertSee('data-today="customers"', false)->assertSee('data-today="parties"', false)  // R11, from /stats?range=today
            ->assertSee('data-today="visitors"', false)->assertSee('Pengunjung hari ini')  // R1: everyone who came in today, resets at 00:00
            ->assertSee('data-today-hint="visitors"', false)          // says "perkiraan" until a door line is drawn
            ->assertDontSee('data-today="female"', false)            // gender/age only on Laporan (user 2026-11-28)
            ->assertDontSee('Fitur lain di CCTV ini')                 // the rest lives in Laporan
            ->assertSee('class="planwrap"', false)->assertSee('data-live="tlist"', false);  // floor plan + status list below
    }

    public function test_parking_shows_slots_and_full_banner_as_trial(): void
    {
        $this->camera(1, 'parkiran', ['P8', 'P1', 'P2', 'P3']);  // P2/P3 'uji coba' since 2026-12-03
        $this->actingAs(User::factory()->create())->get('/?cam=1')->assertOk()
            ->assertSee('data-live="veh_mobil"', false)->assertSee('data-today="veh_in"', false)
            ->assertSee('data-live="slot_used"', false)->assertSee('data-live="full_banner"', false)->assertSee('uji coba');
    }

    public function test_removed_feature_stays_hidden_on_cameras_that_ticked_it(): void
    {
        // a code no longer in config/rcis.php (e.g. dropped later) must not show just because a camera still has it ticked
        $this->assertSame(['R2'], DashboardController::ready(['R99', 'R2']));
        $this->assertSame(['R1'], DashboardController::ready(['R1']));  // R1 back 2026-12-02: visitors today on Beranda
        $this->assertArrayHasKey('R18', config('rcis.features.ruang_makan'));
        $this->assertSame(['R18', 'R19'], DashboardController::ready(['R14', 'R18', 'R19']));  // R14 still ongoing
        $this->assertArrayNotHasKey('R13', config('rcis.features.ruang_makan'));  // tamu belum disapa removed 2026-12-02
        $this->assertSame([], DashboardController::ready(['R13']));
    }

    public function test_ongoing_feature_is_listed_but_cannot_be_ticked(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/')->assertOk()
            ->assertSee('value="R4"', false)
            ->assertSee('value="R14" disabled', false)->assertDontSee('value="R13"', false)->assertSee('Sedang dikembangkan')
            ->assertDontSee('Jadwal bersih meja');
    }

    public function test_saving_keeps_ongoing_features_and_cleaning_ticked_before(): void
    {
        DB::table('cameras')->insert(['id' => 1, 'location' => 'ruang_makan', 'features' => json_encode(['R4', 'R14']),
            'cleaning' => json_encode([['name' => 'Pagi', 'start' => '07:00', 'end' => '08:00', 'min_ratio' => 0.8]]), 'updated_at' => now()]);
        $admin = User::factory()->create(['role' => 'admin']);
        // the disabled checkboxes of ongoing features are not submitted: they must not be wiped
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'ruang_makan', 'features' => ['R4', 'R7'], 'enabled' => '1'])
            ->assertSessionHasNoErrors();
        $row = DB::table('cameras')->where('id', 1)->first();
        $this->assertSame(['R14', 'R4', 'R7'], json_decode($row->features, true));
        $this->assertSame('Pagi', json_decode($row->cleaning, true)[0]['name']);
        // a new ongoing tick cannot be sent by hand either
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'ruang_makan', 'features' => ['R4', 'R15'], 'enabled' => '1']);
        $this->assertNotContains('R15', json_decode(DB::table('cameras')->where('id', 1)->value('features'), true));
    }

    public function test_dining_pages_show_only_proven_features(): void
    {
        $this->camera(1, 'ruang_makan', ['R1', 'R2', 'R4', 'R6', 'R7', 'R11', 'R14', 'R28']);
        $user = User::factory()->create();
        $this->actingAs($user)->get('/')->assertOk()
            ->assertSee('data-live="guests_now"', false)->assertSee('data-live="staff_now"', false)->assertSee('class="planwrap"', false)
            ->assertSee('Pemberitahuan meja')->assertSee('data-live="tables_waiting_food"', false)
            ->assertSee('data-today="visitors"', false)->assertDontSee('data-today="female"', false);
        $this->actingAs($user)->get('/laporan')->assertOk()
            ->assertSee('Rata-rata lama duduk')->assertSee('Rata-rata pesanan datang')->assertSee('Jumlah orang per meja')->assertSee('Meja dan riwayatnya')
            ->assertDontSee('Rata-rata meja dibersihkan')->assertDontSee('id="c_series"', false)
            ->assertDontSee('Jenis kelamin pengunjung')
            ->assertSee('Pengunjung datang')->assertSee('id="visitors"', false)  // R1 total in Laporan (user 2026-12-02), not its hourly door chart
            ->assertDontSee('Skor layanan')->assertDontSee('id="score"', false);  // service score dropped (user 2026-12-02)
    }

    public function test_dining_report_shows_customers_with_evidence_and_plain_gender_numbers(): void
    {
        $this->ready('R28');
        $this->camera(1, 'ruang_makan', ['R2', 'R4', 'R7', 'R11', 'R28']);
        $this->actingAs(User::factory()->create())->get('/laporan')->assertOk()
            ->assertSee('Pelanggan duduk')->assertSee('Meja terlayani')->assertDontSee('dari minggu lalu')->assertSee('id="insights"', false)
            ->assertSee('Unduh Excel')->assertSee('id="pdf_link"', false)  // CSV + PDF document (report.pdf)
            ->assertSee('id="c_seated"', false)->assertSee('id="hour_sessions"', false)    // click a bar = that hour's tables
            ->assertSee('id="hour_log"', false)->assertSee('Tabel per jam')                   // 10:00–11:00, 11:00–12:00, ...
            ->assertSee('id="n_male"', false)->assertSee('id="n_anak"', false)           // plain numbers, no split bars
            ->assertDontSee('id="gender_bars"', false);
    }

    public function test_admin_asks_the_engine_to_find_the_tables_again(): void
    {
        $dir = sys_get_temp_dir().'/rcis_run_test';
        @mkdir($dir);
        @unlink("$dir/kenali_meja_cctv1");
        config(['rcis.run_dir' => $dir]);
        $this->camera(1, 'ruang_makan', ['R4']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/')->assertSee('Kenali ulang meja')->assertSee('Atur kotak meja');
        $this->actingAs(User::factory()->create(['role' => 'petugas']))->get('/')->assertDontSee('Atur kotak meja');
        $this->actingAs(User::factory()->create(['role' => 'petugas']))->post('/cctv/1/kenali-meja')->assertForbidden();
        $this->assertFileDoesNotExist("$dir/kenali_meja_cctv1");
        $this->actingAs($admin)->post('/cctv/1/kenali-meja')->assertRedirect('/?cam=1');
        $this->assertFileExists("$dir/kenali_meja_cctv1");  // the engine of CCTV 1 picks it up within a second
        @unlink("$dir/kenali_meja_cctv1");
    }

    public function test_admin_saves_custom_table_boxes_and_preserves_staff_zones_and_doors(): void
    {
        $runDir = sys_get_temp_dir().'/rcis_run_tbl_test';
        $zonesDir = sys_get_temp_dir().'/rcis_zones_tbl_test';
        @mkdir($runDir, 0775, true);
        @mkdir($zonesDir, 0775, true);
        @unlink("$runDir/kenali_meja_cctv2");
        file_put_contents("$zonesDir/zones_cctv2.yaml", <<<YAML
coordinate_format: normalized
zones:
  - {name: "bar", kind: "staff", polygon: [[0.1, 0.1], [0.2, 0.1], [0.2, 0.2], [0.1, 0.2]]}
  - {name: "meja_lama", kind: "table", polygon: [[0.3, 0.3], [0.4, 0.3], [0.4, 0.4], [0.3, 0.4]]}
doors:
  - {name: "pintu", start: [0.7, 0.3], end: [0.5, 0.3]}
YAML);
        config(['rcis.run_dir' => $runDir, 'rcis.zones_dir' => $zonesDir]);

        $petugas = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($petugas)->postJson('/cctv/2/meja', ['tables' => []])->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->postJson('/cctv/2/meja', [
            'tables' => [
                ['name' => 'meja_1', 'x1' => 0.1, 'y1' => 0.2, 'x2' => 0.3, 'y2' => 0.4],
                ['name' => 'meja_2', 'x1' => 0.5, 'y1' => 0.5, 'x2' => 0.7, 'y2' => 0.7],
            ],
        ])->assertOk()->assertJson(['ok' => true, 'count' => 2]);

        $saved = file_get_contents("$zonesDir/zones_cctv2.yaml");
        $this->assertStringContainsString('name: "bar", kind: "staff"', $saved);
        $this->assertStringContainsString('name: "pintu"', $saved);
        $this->assertStringNotContainsString('meja_lama', $saved);
        $this->assertStringContainsString('name: "meja_1", kind: "table"', $saved);
        $this->assertStringContainsString('name: "meja_2", kind: "table"', $saved);
        $this->assertFileExists("$runDir/kenali_meja_cctv2");

        @unlink("$runDir/kenali_meja_cctv2");
        @unlink("$zonesDir/zones_cctv2.yaml");
    }

    public function test_demo_switch_records_the_cctv_being_watched_only_in_demo_mode(): void
    {
        $file = sys_get_temp_dir().'/rcis_demo_active_test';
        @unlink($file);
        config(['rcis.demo_switch_file' => $file, 'rcis.demo' => false]);
        $user = User::factory()->create();
        $this->actingAs($user)->postJson('/demo/aktif', ['cam' => 2])->assertNotFound();  // real cameras: never paused
        $this->assertFileDoesNotExist($file);
        config(['rcis.demo' => true]);
        $this->actingAs($user)->postJson('/demo/aktif', ['cam' => 2])->assertNoContent();
        $this->assertSame('2', trim(file_get_contents($file)));                               // uji.sh runs CCTV 2, pauses 1 and 3
        $this->actingAs($user)->postJson('/demo/aktif', ['cam' => 'x'])->assertUnprocessable();
        @unlink($file);
    }

    public function test_unset_camera_tab_asks_admin_to_choose_location_and_features(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee('Atur CCTV 1')->assertSee('name="location"', false)->assertSee('value="R4"', false)
            ->assertSee('value="D1"', false)->assertDontSee('Denah meja');
        $this->actingAs(User::factory()->create(['role' => 'petugas']))->get('/')->assertOk()
            ->assertSee('CCTV ini belum diatur')->assertDontSee('name="location"', false);
    }

    public function test_admin_saves_camera_once_and_tab_shows_only_checked_features(): void
    {
        $this->ready('R6');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'ruang_makan', 'features' => ['R6', 'R7']])
            ->assertSessionHasNoErrors()->assertRedirect('/?cam=1');
        $row = DB::table('cameras')->where('id', 1)->first();
        $this->assertSame('ruang_makan', $row->location);
        $this->assertSame(['R6', 'R7'], json_decode($row->features, true));

        $this->actingAs($admin)->get('/')->assertOk()
            ->assertSee('CCTV 1 · Ruang makan')->assertSee('Pemberitahuan meja') // R6: task rail
            ->assertDontSee('Pengunjung per jam')->assertDontSee('Denah meja')     // R1 removed, R4 unchecked
            ->assertSee('Ubah pengaturan');

        $this->actingAs($admin)->put('/cctv/1', ['location' => 'dapur', 'features' => ['D1']])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/')->assertSee('CCTV 1 · Dapur')->assertDontSee('Pemberitahuan meja')
            ->assertSee('data-live="people_now"', false)->assertSee('Pegawai di dapur')       // D1 = people count of this CCTV
            ->assertSee('berlaku setelah mesin CCTV ini dinyalakan ulang');
    }

    public function test_admin_adds_a_named_cctv_and_switches_one_off(): void
    {
        config(['rcis.cameras' => 1]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/')->assertSee('Tambah CCTV')->assertSee('?cam=2', false);
        $this->actingAs($admin)->get('/?cam=2')->assertOk()->assertSee('Atur CCTV 2');  // next free number opens the form
        $this->actingAs($admin)->put('/cctv/2', ['location' => 'parkiran', 'features' => ['P8'], 'name' => 'Parkir depan', 'enabled' => '1'])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/')->assertSee('Parkir depan')->assertSee('?cam=3', false);
        $this->actingAs($admin)->put('/cctv/4', ['location' => 'dapur'])->assertNotFound();  // no gaps: 3 is next

        $this->actingAs($admin)->put('/cctv/2', ['location' => 'parkiran', 'features' => ['P8'], 'name' => 'Parkir depan', 'enabled' => '0']);  // "Aktif" unticked
        $this->actingAs($admin)->get('/')->assertDontSee('Parkir depan');
        $this->actingAs($admin)->get('/live?cam=2')->assertOk();  // still readable, only hidden from the tabs
    }

    public function test_cleaning_schedule_is_saved_per_cctv(): void
    {
        config(['rcis.features.ruang_makan.R15.ready' => true]);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'ruang_makan', 'features' => ['R15'], 'enabled' => '1', 'cleaning' => [
            ['name' => 'Bersih pagi', 'start' => '06:00', 'end' => '08:00', 'min_percent' => '80'],
            ['name' => '', 'start' => '', 'end' => '', 'min_percent' => ''],  // empty row of the form is skipped
        ]])->assertSessionHasNoErrors();
        $this->assertSame([['name' => 'Bersih pagi', 'start' => '06:00', 'end' => '08:00', 'min_ratio' => 0.8]],
            json_decode(DB::table('cameras')->where('id', 1)->value('cleaning'), true));
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'ruang_makan', 'enabled' => '1',
            'cleaning' => [['name' => 'Malam', 'start' => '22:00', 'end' => '25:00', 'min_percent' => '80']]])->assertSessionHasErrors();
    }

    public function test_camera_settings_are_validated_and_admin_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'dapur', 'features' => ['R4']])->assertSessionHasErrors('features.0');
        $this->actingAs($admin)->put('/cctv/1', ['location' => 'gudang', 'features' => []])->assertSessionHasErrors('location');
        $this->actingAs($admin)->put('/cctv/9', ['location' => 'dapur', 'features' => ['D1']])->assertNotFound(); // RCIS_CAMERAS = 2
        $this->actingAs(User::factory()->create(['role' => 'petugas']))
            ->put('/cctv/1', ['location' => 'dapur', 'features' => ['D1']])->assertForbidden();
        $this->assertSame(0, DB::table('cameras')->count());
    }

    public function test_live_reads_the_requested_camera(): void
    {
        $user = User::factory()->create();
        DB::table('live_status')->insert([
            ['id' => 1, 'people_now' => 3, 'updated_at' => now()],
            ['id' => 2, 'people_now' => 7, 'updated_at' => now()],
        ]);
        $this->actingAs($user)->getJson('/live')->assertJson(['available' => true, 'people_now' => 3]);
        $this->actingAs($user)->getJson('/live?cam=2')->assertJson(['available' => true, 'people_now' => 7]);
        $this->actingAs($user)->getJson('/live?cam=17')->assertUnprocessable();  // CCTVs can be added in the web, up to CameraController::MAX
    }

    public function test_parking_tab_shows_vehicles_now(): void
    {
        $user = User::factory()->create();
        $this->camera(2, 'parkiran', ['P8']);
        $this->actingAs($user)->get('/?cam=2')->assertOk()->assertSee('CCTV 2 · Parkiran')
            ->assertSee('data-live="veh_motor"', false)->assertSee('data-live="veh_mobil"', false)->assertDontSee('Denah meja');
        DB::table('live_status')->insert(['id' => 2, 'people_now' => 3, 'updated_at' => now(),
            'counts_json' => json_encode(['motor' => 2, 'mobil' => 1])]);
        $this->actingAs($user)->getJson('/live?cam=2')->assertJson(['counts' => ['motor' => 2, 'mobil' => 1]]);
    }

    public function test_stats_age_and_parking_gate(): void
    {
        $now = CarbonImmutable::parse('2026-11-21 15:00:00');
        DB::table('visits')->insert([
            ['track_id' => 1, 'entered_at' => '2026-11-21 10:00:00', 'role' => 'customer', 'age_est' => 'anak'],
            ['track_id' => 2, 'entered_at' => '2026-11-21 10:05:00', 'role' => 'customer', 'age_est' => 'dewasa'],
            ['track_id' => 3, 'entered_at' => '2026-11-21 10:06:00', 'role' => 'customer', 'age_est' => null],
            ['track_id' => 4, 'entered_at' => '2026-11-21 10:06:00', 'role' => 'staff', 'age_est' => null],
        ]);
        DB::table('table_sessions')->insert(['table_zone' => 'meja_1', 'seated_at' => '2026-11-21 10:07:00', 'party_size' => 3,
            'composition' => '{"anak":1,"dewasa":1}']);  // third guest: age not read
        DB::table('vehicle_crossings')->insert([
            ['vehicle' => 'motor', 'direction' => 'in', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 11:00:00'],
            ['vehicle' => 'motor', 'direction' => 'in', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 11:30:00'],
            ['vehicle' => 'mobil', 'direction' => 'out', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 13:00:00'],
        ]);

        $s = app(StatsService::class)->stats('today', $now);

        $this->assertSame(['anak' => 1, 'dewasa' => 1, 'unknown' => 1], $s['age']);  // only child / adult since 2026-11-26
        $this->assertArrayNotHasKey('plates', $s['kitchen']);  // D3/D4 dropped 6 Dec 2026
        $this->assertSame(['motor' => 2], $s['parking']['in']);
        $this->assertSame(['mobil' => 1], $s['parking']['out']);
        $this->assertSame([2, 0, 1], [$s['parking']['series']['in'][11], $s['parking']['series']['in'][13], $s['parking']['series']['out'][13]]);
        $this->assertNull($s['avg_clean_seconds']);
        DB::table('table_sessions')->insert([
            ['table_zone' => 'meja_1', 'seated_at' => '2026-11-21 12:00:00', 'clean_seconds' => 120],
            ['table_zone' => 'meja_2', 'seated_at' => '2026-11-21 12:00:00', 'clean_seconds' => null], // nothing left to clean
        ]);
        $this->assertEqualsWithDelta(120.0, app(StatsService::class)->stats('today', $now)['avg_clean_seconds'], 0.01);
    }

    public function test_street_funnel_passed_glanced_slowed_entered(): void
    {
        // P10 (mentor 12 Dec): passers-by in front of the restaurant -> looked -> slowed -> drove into the parking
        $now = CarbonImmutable::parse('2026-11-21 15:00:00');
        DB::table('passersby')->insert([
            ['kind' => 'motor', 'passed_at' => '2026-11-21 11:00:00', 'glanced' => 1, 'slowed' => 1, 'glance_known' => 1],
            ['kind' => 'motor', 'passed_at' => '2026-11-21 11:10:00', 'glanced' => 0, 'slowed' => 0, 'glance_known' => 1],
            ['kind' => 'orang', 'passed_at' => '2026-11-21 12:00:00', 'glanced' => 1, 'slowed' => 0, 'glance_known' => 1],
            ['kind' => 'mobil', 'passed_at' => '2026-11-21 12:30:00', 'glanced' => 0, 'slowed' => 1, 'glance_known' => 0],
        ]);
        DB::table('vehicle_crossings')->insert(
            ['vehicle' => 'motor', 'direction' => 'in', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 11:01:00']);

        $f = app(StatsService::class)->stats('today', $now)['parking']['funnel'];

        $this->assertSame(['passed' => 4, 'glance_known' => 3, 'glanced' => 2, 'slowed' => 2, 'entered' => 1],
            array_intersect_key($f, array_flip(['passed', 'glance_known', 'glanced', 'slowed', 'entered'])));
        $this->assertSame(['motor' => 2, 'orang' => 1, 'mobil' => 1], $f['kinds']);
        $this->assertSame([2, 2], [$f['series'][11], $f['series'][12]]);

        $user = User::factory()->create();
        $this->camera(4, 'parkiran', ['P1', 'P8']);
        $this->actingAs($user)->get('/laporan?cam=4')->assertOk()->assertDontSee('id="fun_passed"', false);
        DB::table('cameras')->where('id', 4)->update(['features' => json_encode(['P1', 'P8', 'P10'])]);  // 'uji coba': shown and tagged
        $this->actingAs($user)->get('/laporan?cam=4')->assertOk()->assertSee('id="fun_passed"', false)->assertSee('uji coba');
    }

    public function test_kitchen_load_per_hour_counts_seated_guests_of_every_dining_cctv(): void
    {
        // D13 (6 Dec): seated guests per hour (all dining CCTVs) / average kitchen staff that hour (this kitchen CCTV)
        DB::table('table_sessions')->insert([
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-21 12:05:00', 'party_size' => 4],
            ['camera_id' => 1, 'table_zone' => 'meja_2', 'seated_at' => '2026-11-21 12:30:00', 'party_size' => 2],
            ['camera_id' => 2, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-21 12:40:00', 'party_size' => 3],
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-21 13:00:00', 'party_size' => 2],
        ]);
        DB::table('kitchen_staff')->insert([
            ['camera_id' => 3, 'minute_at' => '2026-11-21 11:00:00', 'people_avg' => 2, 'people_max' => 2],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 12:00:00', 'people_avg' => 2, 'people_max' => 2],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 12:01:00', 'people_avg' => 4, 'people_max' => 5],
        ]);

        $load = app(StatsService::class)->stats('today', CarbonImmutable::parse('2026-11-21 15:00:00'), null, 3)['kitchen']['load'];

        $this->assertSame([0, 9, 2], [$load['guests'][11], $load['guests'][12], $load['guests'][13]]);
        $this->assertSame([2.0, 3.0, null], [$load['staff'][11], $load['staff'][12], $load['staff'][13]]);
        $this->assertSame([0.0, 3.0, null], [$load['per_staff'][11], $load['per_staff'][12], $load['per_staff'][13]]);
    }

    public function test_kitchen_and_parking_tabs_show_new_numbers_and_no_feature_is_coming_soon(): void
    {
        $user = User::factory()->create();
        $this->camera(1, 'dapur', ['D1', 'D2', 'D12', 'D13']);
        $this->camera(2, 'parkiran', ['P1', 'P2', 'P3', 'P8']);
        $this->actingAs($user)->get('/?cam=1')->assertOk()
            ->assertSee('data-live="kitchen_empty"', false)->assertDontSee('data-live="plates_waiting"', false)
            ->assertSee('data-today="veh_in"', false)
            ->assertDontSee('Belum dihitung mesin');
        foreach (config('rcis.features') as $features) {
            foreach ($features as $code => $f) {
                $this->assertNotSame('segera', $f['show'], $code);
            }
        }
        $this->assertArrayNotHasKey('D3', config('rcis.features.dapur'));  // plates on the pass dropped 6 Dec 2026
        $this->actingAs($user)->get('/laporan?cam=1')->assertOk()->assertSee('id="kitchen_load"', false)
            ->assertDontSee('id="c_kitchen"', false)->assertDontSee('id="n_male"', false);
        $this->actingAs($user)->get('/laporan?cam=2')->assertOk()->assertSee('id="c_parking"', false);
        DB::table('live_status')->insert(['id' => 1, 'updated_at' => now(),
            'counts_json' => json_encode(['empty_seconds' => 400])]);
        $this->actingAs($user)->getJson('/live?cam=1')->assertJson(['counts' => ['empty_seconds' => 400]]);
    }

    public function test_report_has_one_tab_per_cctv_and_shows_only_that_cctv(): void
    {
        $user = User::factory()->create();
        $this->ready('R1', 'R28');
        $this->camera(1, 'ruang_makan', ['R1', 'R28']);
        $this->camera(2, 'ruang_makan', ['R11']);
        $this->camera(3, 'dapur', ['D1', 'D2', 'D13']);
        $this->camera(4, 'parkiran', ['P1']);
        $this->actingAs($user)->get('/laporan')->assertOk()  // CCTV 1 by default
            ->assertSee('data-cam="1"', false)->assertSee('data-cam="2"', false)->assertSee('data-cam="3"', false)->assertSee('data-cam="4"', false)
            ->assertSee('CCTV 2 · Ruang makan')->assertSee('CCTV 3 · Dapur')
            ->assertSee('Meja dan riwayatnya')->assertSee('id="n_male"', false)
            ->assertDontSee('id="c_kitchen"', false)->assertDontSee('id="c_parking"', false);
        $this->actingAs($user)->get('/laporan?cam=2')->assertOk()  // second dining CCTV: its own ticks only (no R28)
            ->assertSee('Meja dan riwayatnya')->assertDontSee('id="n_male"', false);
        $this->actingAs($user)->get('/laporan?cam=3')->assertOk()  // kitchen: staff per hour (D1), empty minutes (D2), load (D13)
            ->assertSee('id="c_kitchen_staff"', false)->assertSee('id="kitchen_empty"', false)->assertSee('id="kitchen_load"', false)
            ->assertDontSee('Meja dan riwayatnya')->assertDontSee('id="c_parking"', false);
        $this->actingAs($user)->get('/laporan?cam=9')->assertOk()->assertSee('id="n_male"', false);  // unknown = first CCTV
    }

    public function test_report_without_dining_camera_opens_on_kitchen_and_hides_dining_sections(): void
    {
        $user = User::factory()->create();
        $this->camera(1, 'dapur', ['D1']);
        $this->actingAs($user)->get('/laporan')->assertOk()
            ->assertSee('id="c_kitchen_staff"', false)->assertDontSee('Meja dan riwayatnya')->assertDontSee('id="c_kitchen"', false);
    }

    public function test_stats_are_per_cctv_and_kitchen_staff_per_hour(): void
    {
        $now = CarbonImmutable::parse('2026-11-21 15:00:00');
        DB::table('table_sessions')->insert([
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-21 12:00:00', 'party_size' => 2],
            ['camera_id' => 2, 'table_zone' => 'meja_1', 'seated_at' => '2026-11-21 12:30:00', 'party_size' => 3],
        ]);
        DB::table('kitchen_staff')->insert([
            ['camera_id' => 3, 'minute_at' => '2026-11-21 12:00:00', 'people_avg' => 2, 'people_max' => 3],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 12:01:00', 'people_avg' => 4, 'people_max' => 4],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 13:00:00', 'people_avg' => 0, 'people_max' => 0],
            ['camera_id' => 5, 'minute_at' => '2026-11-21 13:01:00', 'people_avg' => 0, 'people_max' => 0],  // other kitchen
        ]);
        DB::table('alerts')->insert([
            ['camera_id' => 4, 'type' => 'parking_full', 'created_at' => '2026-11-21 11:00:00'],
            ['camera_id' => 4, 'type' => 'parking_full', 'created_at' => '2026-11-21 13:00:00'],
        ]);
        $svc = app(StatsService::class);
        $this->assertSame(5, $svc->stats('today', $now)['customers']);           // no CCTV given = all
        $this->assertSame(3, $svc->stats('today', $now, null, 2)['customers']);  // CCTV 2 only
        $this->assertSame(['meja_1'], array_column($svc->stats('today', $now, null, 1)['tables']->all(), 'table'));
        $k = $svc->stats('today', $now, null, 3)['kitchen'];
        $this->assertEqualsWithDelta(3.0, $k['staff_series'][12], 0.01);  // average people in the 12:00 hour
        $this->assertSame(0.0, (float) $k['staff_series'][13]);
        $this->assertNull($k['staff_series'][9]);                          // no minutes recorded = no number
        $this->assertSame(4, $k['staff_max']);
        $this->assertSame(1, $k['empty_minutes']);                          // CCTV 5's empty minute not counted
        $this->assertSame(2, $svc->stats('today', $now, null, 4)['parking']['full_alerts']);
        $this->assertSame(0, $svc->stats('today', $now, null, 3)['parking']['full_alerts']);
        $this->actingAs(User::factory()->create())->getJson('/stats?range=today&cam=2')->assertOk();
        $this->actingAs(User::factory()->create())->getJson('/stats?cam=abc')->assertStatus(422);
    }

    public function test_busiest_kitchen_hour_and_parking_hour_and_after_hours_vehicles(): void
    {
        $now = CarbonImmutable::parse('2026-11-21 21:00:00');
        DB::table('kitchen_staff')->insert([
            ['camera_id' => 3, 'minute_at' => '2026-11-21 09:00:00', 'people_avg' => 1, 'people_max' => 1],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 12:00:00', 'people_avg' => 3, 'people_max' => 4],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 12:01:00', 'people_avg' => 4, 'people_max' => 4],
            ['camera_id' => 3, 'minute_at' => '2026-11-21 18:00:00', 'people_avg' => 2, 'people_max' => 2],
        ]);
        DB::table('vehicle_crossings')->insert([
            ['camera_id' => 4, 'vehicle' => 'mobil', 'direction' => 'in', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 12:10:00'],
            ['camera_id' => 4, 'vehicle' => 'mobil', 'direction' => 'in', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 19:10:00'],
            ['camera_id' => 4, 'vehicle' => 'motor', 'direction' => 'in', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 19:20:00'],
            ['camera_id' => 4, 'vehicle' => 'motor', 'direction' => 'out', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 12:20:00'],
            ['camera_id' => 4, 'vehicle' => 'motor', 'direction' => 'out', 'gate' => 'gerbang', 'crossed_at' => '2026-11-21 12:30:00'],
        ]);
        DB::table('alerts')->insert(['camera_id' => 4, 'type' => 'parking_after_hours', 'created_at' => '2026-11-21 02:00:00']);
        $svc = app(StatsService::class);
        $this->assertSame(['hour' => '12', 'avg' => 3.5], $svc->stats('today', $now, null, 3)['kitchen']['peak_hour']);  // D11
        $p = $svc->stats('today', $now, null, 4)['parking'];
        $this->assertSame(['hour' => '19', 'count' => 2], $p['peak_hour']);  // P9: vehicles IN, not out
        $this->assertSame(1, $p['after_hours_alerts']);                     // P7
        $this->assertNull($svc->stats('today', $now, null, 2)['kitchen']['peak_hour']);  // no data = no hour

        $user = User::factory()->create();
        $this->camera(3, 'dapur', ['D1', 'D11']);
        $this->camera(4, 'parkiran', ['P1', 'P9', 'P7', 'P8']);
        $this->actingAs($user)->get('/laporan?cam=3')->assertOk()->assertSee('id="kitchen_peak"', false);
        $this->actingAs($user)->get('/laporan?cam=4')->assertOk()->assertSee('id="parking_peak"', false)->assertSee('id="parking_night"', false);
        $this->actingAs($user)->get('/?cam=4')->assertOk()->assertSee('data-live="night_banner"', false);
        DB::table('cameras')->where('id', 4)->update(['features' => json_encode(['P1', 'P8'])]);
        $this->actingAs($user)->get('/?cam=4')->assertOk()->assertDontSee('data-live="night_banner"', false);
    }

    public function test_table_history_is_per_cctv(): void
    {
        DB::table('table_sessions')->insert([
            ['camera_id' => 1, 'table_zone' => 'meja_1', 'seated_at' => now()->startOfDay()->addHours(9), 'party_size' => 2],
            ['camera_id' => 2, 'table_zone' => 'meja_1', 'seated_at' => now()->startOfDay()->addHours(10), 'party_size' => 4],
        ]);
        $this->actingAs(User::factory()->create())->getJson('/meja/meja_1?cam=2')->assertOk()
            ->assertJsonCount(1, 'sessions')->assertJsonPath('sessions.0.party_size', 4);
    }

    public function test_beranda_is_split_per_location_and_unset_cctvs_show_everywhere(): void
    {
        config(['rcis.cameras' => 3]);
        $this->camera(1, 'ruang_makan', ['R4']);
        $this->camera(2, 'dapur', ['D1']);
        $user = User::factory()->create();
        $this->actingAs($user)->get('/beranda/dapur')->assertOk()
            ->assertSee('CCTV 2 · Dapur')->assertDontSee('CCTV 1 · Ruang makan')   // another location's CCTV: its own page
            ->assertSee('CCTV 3 · belum diatur')                                    // not set up yet: on every page
            ->assertSee(route('beranda', 'ruang-makan'))->assertDontSee(route('beranda', 'parkiran'));  // menu: used locations only
        $this->actingAs($user)->get('/?cam=2')->assertOk()->assertSee('CCTV 2 · Dapur')->assertDontSee('CCTV 1 · Ruang makan');
        $this->actingAs($user)->get('/')->assertOk()->assertSee('CCTV 1 · Ruang makan')->assertDontSee('CCTV 2 · Dapur');
        $this->actingAs($user)->get('/beranda/kantor')->assertNotFound();
    }
}
