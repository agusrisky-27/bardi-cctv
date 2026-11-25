<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CameraController extends Controller
{
    public const MAX = 16;

    /** Tabs: CCTV 1..RCIS_CAMERAS plus every CCTV added in the web, minus the ones switched off. */
    public static function ids(): array
    {
        $rows = DB::table('cameras')->pluck('enabled', 'id');
        $ids = collect(range(1, config('rcis.cameras')))->merge($rows->keys())->unique()
            ->reject(fn ($id) => isset($rows[$id]) && ! $rows[$id])->sort()->values()->all();

        return $ids ?: [1];
    }

    /** Number a new CCTV gets: one past the highest known, so numbers stay without gaps. */
    public static function nextId(): int
    {
        return max([config('rcis.cameras'), ...DB::table('cameras')->pluck('id')->all()]) + 1;
    }

    /** Admin sets where CCTV {cam} hangs, its name, on/off, features and cleaning windows. Changeable any time. */
    public function update(Request $request, int $cam): RedirectResponse
    {
        abort_unless($cam >= 1 && $cam <= min(self::nextId(), self::MAX), 404);
        $catalog = config('rcis.features');
        $data = $request->validate([
            'location' => ['required', Rule::in(array_keys(config('rcis.locations')))],
            'features' => ['array'],
            // only features of the chosen location: a parking feature on a kitchen camera makes no sense
            'features.*' => ['string', Rule::in(array_keys($catalog[$request->input('location')] ?? []))],
            'name' => ['nullable', 'string', 'max:60'],
            'enabled' => ['nullable', 'boolean'],
            'cleaning' => ['array', 'max:6'],
            'cleaning.*.name' => ['nullable', 'string', 'max:60'],
            'cleaning.*.start' => ['nullable', 'date_format:H:i'],
            'cleaning.*.end' => ['nullable', 'date_format:H:i'],
            'cleaning.*.min_percent' => ['nullable', 'integer', 'between:1,100'],
        ]);
        // R15 windows: a row without both times is an unused line of the form. end < start = runs past midnight.
        $cleaning = collect($data['cleaning'] ?? [])->filter(fn ($w) => ! empty($w['start']) && ! empty($w['end']))
            ->map(fn ($w) => ['name' => trim($w['name'] ?? '') ?: 'Bersih meja', 'start' => $w['start'], 'end' => $w['end'],
                'min_ratio' => ((int) ($w['min_percent'] ?? 80)) / 100])->values()->all();
        $features = array_values(array_unique($data['features'] ?? []));
        sort($features);

        DB::table('cameras')->updateOrInsert(['id' => $cam], [
            'location' => $data['location'], 'features' => json_encode($features), 'updated_at' => now(),
            'name' => trim($data['name'] ?? '') ?: null, 'enabled' => $request->boolean('enabled', true),
            'cleaning' => $data['location'] === 'ruang_makan' && $cleaning ? json_encode($cleaning) : null,
        ]);

        return redirect()->route('dashboard', ['cam' => $cam])->with('status', "Pengaturan CCTV {$cam} disimpan.");
    }
}
