<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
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
    /** "Kenali ulang meja": tables moved or pushed together; the engine of this CCTV rebuilds them (rcis.pipeline.take_signal). */
    public function recalibrate(int $cam): RedirectResponse
    {
        abort_unless($cam >= 1 && $cam <= self::MAX, 404);
        $dir = config('rcis.run_dir');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        file_put_contents("$dir/kenali_meja_cctv{$cam}", (string) time());

        return redirect()->route('dashboard', ['cam' => $cam])
            ->with('status', "CCTV {$cam}: meja dikenali ulang dalam beberapa detik (mesin CCTV harus menyala).");
    }

    /** Admin saves normalized table polygons drawn in the web editor to configs/zones*.yaml and triggers reload. */
    public function saveTables(Request $request, int $cam): JsonResponse
    {
        abort_unless($cam >= 1 && $cam <= self::MAX, 404);
        $data = $request->validate([
            'tables' => ['present', 'array', 'max:40'],
            'tables.*.name' => ['nullable', 'string', 'max:32'],
            'tables.*.x1' => ['required', 'numeric', 'between:0,1'],
            'tables.*.y1' => ['required', 'numeric', 'between:0,1'],
            'tables.*.x2' => ['required', 'numeric', 'between:0,1'],
            'tables.*.y2' => ['required', 'numeric', 'between:0,1'],
        ]);

        $dir = rtrim((string) config('rcis.zones_dir', base_path('../configs')), '/');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir.'/'.($cam === 1 ? 'zones.yaml' : "zones_cctv{$cam}.yaml");

        // Preserve non-table zones (bar/staff/restricted) and doors from existing YAML.
        $keptZones = [];
        $keptDoors = [];
        if (is_file($file)) {
            $section = null;
            $cur = [];
            $flush = function () use (&$cur, &$section, &$keptZones, &$keptDoors) {
                if (! $cur) {
                    return;
                }
                $block = implode("\n", $cur);
                if ($section === 'zones' && ! preg_match('/\bkind\s*:\s*["\']?table["\']?/i', $block)) {
                    $keptZones[] = $block;
                } elseif ($section === 'doors') {
                    $keptDoors[] = $block;
                }
                $cur = [];
            };
            foreach (file($file, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
                $trim = trim($line);
                if ($trim === '' || str_starts_with($trim, '#')) {
                    continue;
                }
                if (preg_match('/^(zones|doors|coordinate_format)\s*:/', $trim, $m)) {
                    $flush();
                    $section = $m[1] === 'coordinate_format' ? null : $m[1];
                    continue;
                }
                if (str_starts_with($trim, '-')) {
                    $flush();
                    $cur[] = $line;
                } elseif ($cur) {
                    $cur[] = $line;
                }
            }
            $flush();
        }

        $tableLines = [];
        foreach ($data['tables'] as $idx => $t) {
            $x1 = min((float) $t['x1'], (float) $t['x2']);
            $x2 = max((float) $t['x1'], (float) $t['x2']);
            $y1 = min((float) $t['y1'], (float) $t['y2']);
            $y2 = max((float) $t['y1'], (float) $t['y2']);
            if ($x2 - $x1 < 0.01 || $y2 - $y1 < 0.01) {
                continue;
            }
            $rawName = trim((string) ($t['name'] ?? ''));
            $name = preg_replace('/[^a-zA-Z0-9_]/', '_', $rawName) ?: 'meja_'.($idx + 1);
            $tableLines[] = sprintf(
                '  - {name: "%s", kind: "table", polygon: [[%.4f, %.4f], [%.4f, %.4f], [%.4f, %.4f], [%.4f, %.4f]]}',
                $name, $x1, $y1, $x2, $y1, $x2, $y2, $x1, $y2
            );
        }

        $yaml = ["coordinate_format: normalized"];
        $allZones = array_merge($keptZones, $tableLines);
        $yaml[] = $allZones ? "zones:\n".implode("\n", $allZones) : 'zones: []';
        $yaml[] = $keptDoors ? "doors:\n".implode("\n", $keptDoors) : 'doors: []';
        file_put_contents($file, implode("\n", $yaml)."\n");

        $runDir = config('rcis.run_dir');
        if (! is_dir($runDir)) {
            @mkdir($runDir, 0775, true);
        }
        file_put_contents("$runDir/kenali_meja_cctv{$cam}", (string) time());

        return response()->json(['ok' => true, 'count' => count($tableLines)]);
    }

    public function update(Request $request, int $cam): RedirectResponse
    {
        abort_unless($cam >= 1 && $cam <= min(self::nextId(), self::MAX), 404);
        $catalog = config('rcis.features');
        $data = $request->validate([
            'location' => ['required', Rule::in(array_keys(config('rcis.locations')))],
            'features' => ['array'],
            // only features of the chosen location: a parking feature on a kitchen camera makes no sense
            // only ready features of the chosen location (an ongoing one cannot be ticked, not even by hand)
            'features.*' => ['string', Rule::in(array_keys(array_filter($catalog[$request->input('location')] ?? [], fn ($f) => $f['ready'] ?? true)))],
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
        // ongoing features ticked before stay saved: their checkboxes are disabled, so the browser does not send them
        $old = DB::table('cameras')->where('id', $cam)->first();
        $ongoing = array_keys(array_filter($catalog[$data['location']], fn ($f) => ! ($f['ready'] ?? true)));
        $kept = $old && $old->location === $data['location'] ? array_intersect(json_decode($old->features, true) ?: [], $ongoing) : [];
        $features = array_values(array_unique([...($data['features'] ?? []), ...$kept]));
        sort($features);
        if (! ($catalog['ruang_makan']['R15']['ready'] ?? true) && $old && $old->location === 'ruang_makan') {
            $cleaning = json_decode($old->cleaning ?? 'null', true) ?: [];  // R15 form hidden: keep the saved schedule
        }

        DB::table('cameras')->updateOrInsert(['id' => $cam], [
            'location' => $data['location'], 'features' => json_encode($features), 'updated_at' => now(),
            'name' => trim($data['name'] ?? '') ?: null, 'enabled' => $request->boolean('enabled', true),
            'cleaning' => $data['location'] === 'ruang_makan' && $cleaning ? json_encode($cleaning) : null,
        ]);

        return redirect()->route('dashboard', ['cam' => $cam])->with('status', "Pengaturan CCTV {$cam} disimpan.");
    }
}
