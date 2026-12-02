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
    public function index(Request $request): View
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

        return view('dashboard', [
            'cameras' => $cameras,
            'active' => isset($cameras[$active]) ? $active : array_key_first($cameras),
            'nextCam' => $canAdd && ! isset($cameras[$next]) ? $next : null,
            'locations' => config('rcis.locations'),
            'catalog' => config('rcis.features'),
            'kitchenVideo' => is_file((string) config('rcis.kitchen_video')),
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
        // One tab per location that has a CCTV; no CCTV set yet = dining room only (the original single-camera setup)
        $cams = DB::table('cameras')->whereNotNull('location')->orderBy('id')->get(['id', 'location', 'features']);
        $tabs = array_intersect_key(config('rcis.locations'), $cams->pluck('location')->flip()->all()) ?: ['ruang_makan' => 'Ruang makan'];
        $active = is_string($l = $request->query('lokasi')) && isset($tabs[$l]) ? $l : array_key_first($tabs);
        // Sections of this tab only when one of its CCTVs has that feature ticked
        $codes = $cams->where('location', $active)->flatMap(fn ($c) => json_decode($c->features, true) ?: [])->unique()->all();
        $ticked = self::reported($codes);
        // R1 total only (one summary card): its hourly door chart stays off the Laporan (user 2026-12-02)
        $visitorsOn = $active === 'ruang_makan' && in_array('R1', self::ready($codes), true);

        $range = is_string($r = $request->query('range')) && isset(StatsService::RANGES[$r]) ? $r : array_key_first(StatsService::RANGES);  // kept when switching tabs

        $camOf = $cams->groupBy('location')->map(fn ($c) => $c->first()->id)->all();  // uji.sh demo: which engine to run
        return view('report', ['ranges' => StatsService::RANGES, 'range' => $range, 'ticked' => $ticked, 'visitorsOn' => $visitorsOn, 'tabs' => $tabs, 'active' => $active, 'camOf' => $camOf]);
    }

    /** "Simpan PDF": the dining report as a tidy document (tables like a spreadsheet), printed by the browser. */
    public function reportPdf(Request $request, StatsService $service): View
    {
        $range = $this->range($request);
        $ticked = self::reported(DB::table('cameras')->where('location', 'ruang_makan')->pluck('features')
            ->flatMap(fn ($f) => json_decode($f, true) ?: [])->unique()->all());

        return view('report-pdf', ['s' => $service->stats($range), 'rangeLabel' => StatsService::RANGES[$range], 'ticked' => $ticked]);
    }

    public function stats(Request $request, StatsService $service): JsonResponse
    {
        return response()->json($service->stats($this->range($request)));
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

        return response()->json([
            'available' => $row !== null && $age <= config('rcis.live_stale_seconds'),
            'updated_at' => $row?->updated_at,
            'people_now' => $row?->people_now,
            'tables_occupied' => $row?->tables_occupied,
            'tables_waiting_food' => $row?->tables_waiting_food,
            'count_in' => $row?->count_in,
            'count_out' => $row?->count_out,
            'fps' => $row?->fps,
            'tables' => json_decode($row?->tables_json ?? '[]', true) ?: [], // floor plan: name, status, box, guests
            // kitchen: plates_waiting, plate_wait_max, empty_seconds; parking: {"motor": 2, ...}, slots, slot_used, full
            'counts' => json_decode($row?->counts_json ?? '[]', true) ?: [],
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
