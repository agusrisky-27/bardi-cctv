<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AlertPageTest extends TestCase
{
    use RefreshDatabase;

    private function row(string $label): string
    {
        return '<span class="tag tag-warn">'.$label.'</span>';
    }

    private function alert(string $type, ?string $zone, string $at, int $cam = 1, ?string $photo = null): int
    {
        return DB::table('alerts')->insertGetId(['camera_id' => $cam, 'type' => $type, 'zone_name' => $zone,
            'created_at' => $at, 'snapshot_path_blurred' => $photo]);
    }

    public function test_staff_and_admin_see_the_alert_history_in_the_menu(): void
    {
        $this->alert('food_late', 'meja_3', now()->format('Y-m-d H:i:s'));
        $this->alert('after_hours', null, now()->subDays(3)->format('Y-m-d H:i:s'));
        $staff = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($staff)->get('/')->assertSee(route('alerts'), false);
        $this->actingAs($staff)->get('/peringatan')->assertOk()
            ->assertSee($this->row('Makanan terlambat'), false)->assertSee('Meja 3')
            ->assertDontSee($this->row('Di luar jam buka'), false);  // 3 days ago is outside "hari ini"
        $this->actingAs($staff)->get('/peringatan?range=7d')->assertSee($this->row('Di luar jam buka'), false)->assertSee('2 peringatan');
    }

    public function test_filters_by_cctv_and_type(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $this->alert('kitchen_empty', null, $now, 2);
        $this->alert('food_late', 'meja_1', $now, 1);
        $user = User::factory()->create();
        $this->actingAs($user)->get('/peringatan?cam=2')->assertSee($this->row('Dapur kosong'), false)->assertDontSee($this->row('Makanan terlambat'), false);
        $this->actingAs($user)->get('/peringatan?type=food_late')->assertSee($this->row('Makanan terlambat'), false)->assertDontSee($this->row('Dapur kosong'), false);
        $this->actingAs($user)->get('/peringatan?range=yesterday')->assertSee('Tidak ada peringatan pada rentang ini');
    }

    public function test_blurred_photo_is_served_only_from_the_alerts_folder(): void
    {
        $dir = sys_get_temp_dir().'/rcis_alerts_'.uniqid();
        mkdir($dir);
        file_put_contents("$dir/after_hours_x.jpg", 'jpeg');
        file_put_contents(sys_get_temp_dir().'/rcis_secret.jpg', 'secret');
        config(['rcis.alerts_dir' => $dir]);
        $ok = $this->alert('after_hours', null, now()->format('Y-m-d H:i:s'), 1, "$dir/after_hours_x.jpg");
        $outside = $this->alert('after_hours', null, now()->format('Y-m-d H:i:s'), 1, "$dir/../rcis_secret.jpg");
        $user = User::factory()->create();
        $this->actingAs($user)->get('/peringatan')->assertSee(route('alerts.photo', $ok), false)
            ->assertSee('<dialog id="photo"', false)->assertSee('Tutup')->assertDontSee('target="_blank"', false);  // photo opens in a pop-up, not a new page
        $this->assertSame('jpeg', $this->actingAs($user)->get("/peringatan/$ok/foto")->assertOk()->streamedContent());
        $this->actingAs($user)->get("/peringatan/$outside/foto")->assertNotFound();
        auth()->logout();
        $this->get("/peringatan/$ok/foto")->assertRedirect('/login');
    }

    public function test_report_no_longer_repeats_the_alert_table(): void
    {
        $this->actingAs(User::factory()->create())->get('/laporan')->assertOk()->assertDontSee('id="alerts_panel"', false);
    }
}
