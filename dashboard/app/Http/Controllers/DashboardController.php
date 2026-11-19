<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        return view('dashboard', ['engineUrl' => config('rcis.engine_url'), 'ranges' => StatsService::RANGES]);
    }

    public function stats(Request $request, StatsService $service): JsonResponse
    {
        $range = $request->validate(['range' => ['nullable', Rule::in(array_keys(StatsService::RANGES))]])['range'] ?? 'today';

        return response()->json($service->stats($range));
    }

    /** Current state written by the Python engine every few seconds. */
    public function live(): JsonResponse
    {
        $row = DB::table('live_status')->where('id', 1)->first();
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
            'engine_query' => $this->engineQuery(),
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
