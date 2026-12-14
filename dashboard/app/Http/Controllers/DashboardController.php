<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    /** Locations that have an enabled CCTV, in config order: the Beranda pages in the menu (none yet = Ruang makan). */
    public static function navLocations(): array
    {
        $used = DB::table('cameras')->where('enabled', true)->whereNotNull('location')->pluck('location')->all();

        return array_values(array_filter(array_keys(config('rcis.locations')), fn ($l) => in_array($l, $used, true))) ?: ['ruang_makan'];
    }

    /** Beranda of one location (/beranda/dapur). "/" = the location of ?cam=N, else of the first set-up CCTV.
     *  CCTVs not set up yet (and "Tambah CCTV") show on every location, so an admin can always reach them. */
    public function index(Request $request, ?string $lokasi = null): View
    {
        $saved = DB::table('cameras')->get()->keyBy('id');
        $active = (int) $request->query('cam', 1);
        $next = CameraController::nextId();
        $canAdd = $request->user()->can('admin') && $next <= CameraController::MAX;
        $ids = CameraController::ids();
        if ($canAdd && $active === $next) {
            $ids[] = $next;  // "Tambah CCTV": empty settings form, saved = the CCTV exists
        }
        $cameras = [];
        foreach ($ids as $n) {
            $row = $saved[$n] ?? null;
            $cameras[$n] = [
                'id' => $n,
                'name' => $row?->name,
                'enabled' => $row ? (bool) $row->enabled : true,
                'location' => $row?->location,
                'features' => $row ? self::ready(json_decode($row->features, true) ?: []) : [],
                'cleaning' => $row ? (json_decode($row->cleaning ?? '[]', true) ?: []) : [],
                'engine' => $this->engineUrl($n),
            ];
        }

        $location = $lokasi !== null ? str_replace('-', '_', $lokasi)
            : (($cameras[$active]['location'] ?? null) ?: (collect($cameras)->pluck('location')->filter()->first() ?? 'ruang_makan'));
        $cameras = array_filter($cameras, fn ($c) => in_array($c['location'], [$location, null], true));

        return view('dashboard', [
            'cameras' => $cameras,
            'location' => $location,
            'active' => isset($cameras[$active]) ? $active : array_key_first($cameras),
            'nextCam' => $canAdd && ! isset($cameras[$next]) ? $next : null,
            'locations' => config('rcis.locations'),
            'catalog' => config('rcis.features'),
            'kitchenVideo' => is_file((string) config('rcis.kitchen_video')),
            'trial' => self::trial(),
        ]);
    }

    /** CCTV n's engine serves video on the configured port + n - 1 (8000, 8001, ...). */
    private function engineUrl(int $n): string
    {
        $base = config('rcis.engine_url');
        $u = $base === '' ? false : parse_url($base);
        if (! $u || ! isset($u['host'])) {
            return '';
        }

        return ($u['scheme'] ?? 'http').'://'.$u['host'].':'.(($u['port'] ?? 8000) + $n - 1);
    }

    /** CCTV 2 placeholder clip. A file response answers Range requests, which Safari needs to play video. */
    public function kitchenVideo(): BinaryFileResponse
    {
        $path = (string) config('rcis.kitchen_video');
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'video/mp4', 'Cache-Control' => 'private, max-age=3600']);
    }

    /** Ready features shown in Laporan / PDF / Excel: R1 (visitors today) is a Beranda number only (user 2026-12-02). */
    public static function reported(array $codes): array
    {
        return array_values(array_diff(self::ready($codes), ['R1']));
    }

    /** Features shown with an "uji coba" tag (config rcis.features trial=true). */
    public static function trial(): array
    {
        return collect(config('rcis.features'))->flatMap(fn ($f) => $f)->filter(fn ($f) => ! empty($f['trial']))->keys()->all();
    }

    /** Ticked features minus the ones hidden until tested (config rcis.features ready=false). */
    public static function ready(array $codes): array
    {
        $all = collect(config('rcis.features'))->flatMap(fn ($f) => $f);
        $hidden = $all->filter(fn ($f) => ! ($f['ready'] ?? true))->keys()->all();
        // removed features (e.g. R1, 2026-12-01) may still be ticked on a camera: only known codes count
        return array_values(array_intersect(array_diff($codes, array_diff($hidden, config('rcis.preview', []))), $all->keys()->all()));
    }

    public function report(Request $request): View
    {
        // One tab per CCTV that has a location (user 2026-12-03: two dining CCTVs each get their own numbers);
        // no CCTV set yet = CCTV 1 as dining room (the original single-camera setup)
        $cams = DB::table('cameras')->whereNotNull('location')->orderBy('id')->get(['id', 'location', 'features', 'name'])->keyBy('id');
        if ($cams->isEmpty()) {
            $cams = collect([1 => (object) ['id' => 1, 'location' => 'ruang_makan', 'features' => '[]', 'name' => null]]);
        }
        $locations = config('rcis.locations');
        $tabs = $cams->map(fn ($c) => 'CCTV '.$c->id.' · '.($c->name ?: ($locations[$c->location] ?? $c->location)))->all();
        $cam = (int) $request->query('cam', 0);
        $cam = isset($tabs[$cam]) ? $cam : array_key_first($tabs);
        $active = $cams[$cam]->location;
        // Sections of this tab only when this CCTV has that feature ticked
        $codes = json_decode($cams[$cam]->features, true) ?: [];
        $ticked = self::reported($codes);
        // R1 total only (one summary card): its hourly door chart stays off the Laporan (user 2026-12-02)
        $visitorsOn = $active === 'ruang_makan' && in_array('R1', self::ready($codes), true);

        $range = is_string($r = $request->query('range')) && isset(StatsService::RANGES[$r]) ? $r : array_key_first(StatsService::RANGES);  // kept when switching tabs

        return view('report', ['ranges' => StatsService::RANGES, 'range' => $range, 'ticked' => $ticked, 'visitorsOn' => $visitorsOn,
            'tabs' => $tabs, 'active' => $active, 'cam' => $cam, 'trial' => self::trial()]);
    }

    /** "Simpan PDF": the dining report as a tidy document (tables like a spreadsheet), printed by the browser. */
    public function reportPdf(Request $request, StatsService $service): View
    {
        $range = $this->range($request);
        $cam = $this->cam($request);  // the Laporan tab's CCTV; none = all dining CCTVs together
        $ticked = self::reported(DB::table('cameras')->where('location', 'ruang_makan')->when($cam, fn ($q) => $q->where('id', $cam))
            ->pluck('features')->flatMap(fn ($f) => json_decode($f, true) ?: [])->unique()->all());

        return view('report-pdf', ['s' => $service->stats($range, null, null, $cam), 'rangeLabel' => StatsService::RANGES[$range], 'ticked' => $ticked]);
    }

    public function stats(Request $request, StatsService $service): JsonResponse
    {
        return response()->json($service->stats($this->range($request), null, null, $this->cam($request)));
    }

    /** ?cam=N: one CCTV's numbers; none = all CCTVs together. */
    private function cam(Request $request): ?int
    {
        return $request->validate(['cam' => ['nullable', 'integer', 'between:1,'.CameraController::MAX]])['cam'] ?? null;
    }

    /** uji.sh demo: remember which CCTV someone is looking at; uji.sh runs only that engine (the rest are paused). */
    public function demoActive(Request $request): Response
    {
        abort_unless(config('rcis.demo'), 404);  // a real camera is never paused from the web
        $cam = $request->validate(['cam' => ['required', 'integer', 'between:1,9']])['cam'];
        file_put_contents(config('rcis.demo_switch_file'), $cam);
        return response()->noContent();
    }

    /** One table's sessions in the range, oldest first: answers "how long did table 5 wait at noon?". */
    public function history(Request $request, StatsService $service, string $table): JsonResponse
    {
        [$start, $end] = $service->bounds($this->range($request));

        return response()->json(['table' => $table, 'sessions' => DB::table('table_sessions')
            ->when($this->cam($request), fn ($q, $cam) => $q->where('camera_id', $cam))  // meja_1 exists on every dining CCTV
            ->where('table_zone', $table)->where('seated_at', '>=', $start)->where('seated_at', '<', $end)
            ->orderBy('seated_at')->get(['seated_at', 'food_arrived_at', 'wait_seconds', 'left_at', 'party_size'])]);
    }

    private function range(Request $request): string
    {
        return $request->validate(['range' => ['nullable', Rule::in(array_keys(StatsService::RANGES))]])['range'] ?? 'today';
    }

    /** Current state of one CCTV, written by its Python engine every few seconds (live_status.id = CCTV number). */
    public function live(Request $request): JsonResponse
    {
        $cam = $request->validate(['cam' => ['nullable', 'integer', 'between:1,'.CameraController::MAX]])['cam'] ?? 1;
        $row = DB::table('live_status')->where('id', $cam)->first();
        $age = $row ? CarbonImmutable::parse($row->updated_at)->diffInSeconds(CarbonImmutable::now(), true) : null;

        $counts = json_decode($row?->counts_json ?? '[]', true) ?: [];
        $guestsNow = $row === null ? null : ($counts['guests_now'] ?? max(0, (int) $row->people_now - (int) ($counts['staff_now'] ?? 0)));
        if ($row !== null && ! array_key_exists('guests_now', $counts)) {
            $counts['guests_now'] = $guestsNow;
        }

        return response()->json([
            'available' => $row !== null && $age <= config('rcis.live_stale_seconds'),
            'updated_at' => $row?->updated_at,
            'people_now' => $row?->people_now,
            'guests_now' => $guestsNow,
            'tables_occupied' => $row?->tables_occupied,
            'tables_waiting_food' => $row?->tables_waiting_food,
            'count_in' => $row?->count_in,
            'count_out' => $row?->count_out,
            'fps' => $row?->fps,
            'tables' => json_decode($row?->tables_json ?? '[]', true) ?: [], // floor plan: name, status, box, guests
            // kitchen: empty_seconds; parking: {"motor": 2, ...}, slots, slot_used, full
            'counts' => $counts,
            'engine_query' => $this->engineQuery(),
            'food_late_minutes' => (int) config('services.telegram.food_late_minutes', 20), // same limit as the Telegram alert
        ]);
    }

    /** Signed, expiring query for the Python video server (see sign() in src/rcis/web/__init__.py). */
    private function engineQuery(): string
    {
        $secret = config('rcis.engine_secret');
        if ($secret === '') {
            return '';
        }
        $exp = time() + config('rcis.engine_link_seconds');

        return http_build_query(['exp' => $exp, 'sig' => hash_hmac('sha256', (string) $exp, $secret)]);
    }
}
