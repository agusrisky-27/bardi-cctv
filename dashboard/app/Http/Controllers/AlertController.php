<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Peringatan: history of every alert (engine with blurred photo, Telegram bot without), 30 days like the engine keeps them. */
class AlertController extends Controller
{
    public const RANGES = ['today' => 'Hari ini', 'yesterday' => 'Kemarin', '7d' => '7 hari', '30d' => '30 hari'];

    public function index(Request $request, StatsService $stats): View
    {
        $range = array_key_exists($request->query('range'), self::RANGES) ? $request->query('range') : 'today';
        [$start, $end] = $stats->bounds($range);
        $types = config('rcis.alert_types');
        $type = array_key_exists((string) $request->query('type'), $types) ? $request->query('type') : null;
        $cam = $request->integer('cam') ?: null;
        $cameras = DB::table('cameras')->pluck('location', 'id');

        $alerts = DB::table('alerts')->where('created_at', '>=', $start)->where('created_at', '<', $end)
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($cam, fn ($q) => $q->where('camera_id', $cam))
            ->orderByDesc('created_at')->orderByDesc('id')->limit(500)->get();

        return view('alerts', compact('alerts', 'range', 'type', 'cam', 'types', 'cameras') + ['ranges' => self::RANGES]);
    }

    public function photo(int $id): BinaryFileResponse
    {
        $path = DB::table('alerts')->where('id', $id)->value('snapshot_path_blurred');
        abort_unless($path, 404);
        // engine writes "data/alerts/x.jpg" relative to the project folder
        $file = realpath(str_starts_with($path, '/') ? $path : base_path('../'.$path));
        $dir = realpath((string) config('rcis.alerts_dir'));
        abort_unless($file && $dir && str_starts_with($file, $dir.DIRECTORY_SEPARATOR) && is_file($file), 404);

        return response()->file($file, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=86400']);
    }
}
