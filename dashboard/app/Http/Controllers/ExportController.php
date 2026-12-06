<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Unduh rekap": one CSV per time range with the same features as Laporan (ticked + ready): summary, per hour/day,
 * party sizes, areas, every table visit (to check against the restaurant's order notes), doors and visits once ready.
 * Semicolon separator + decimal comma + UTF-8 BOM so it opens in columns in Excel/Numbers with Indonesian settings.
 */
class ExportController extends Controller
{
    private const GENDER = ['male' => 'Laki-laki', 'female' => 'Perempuan'];

    public function __invoke(Request $request, StatsService $service): StreamedResponse
    {
        $in = $request->validate(['range' => ['nullable', Rule::in(array_keys(StatsService::RANGES))],
            'cam' => ['nullable', 'integer', 'between:1,'.CameraController::MAX]]);
        $range = $in['range'] ?? 'today';
        $cam = $in['cam'] ?? null;  // Laporan tab of one CCTV; none = all CCTVs together
        $s = $service->stats($range, null, null, $cam);
        // same rule as Beranda/Laporan: only features ticked on a CCTV and judged ready (config rcis.features)
        $ticked = DashboardController::reported(DB::table('cameras')->whereNotNull('location')->when($cam, fn ($q) => $q->where('id', $cam))->pluck('features')
            ->flatMap(fn ($f) => json_decode($f, true) ?: [])->unique()->all());
        $on = fn (string $code) => in_array($code, $ticked, true);
        $visits = ! $on('R1') ? collect() : DB::table('visits')->where('role', 'customer')->when($cam, fn ($q) => $q->where('camera_id', $cam))
            ->where('entered_at', '>=', $s['start'])->where('entered_at', '<', $s['end'])
            ->orderBy('entered_at')->get(['entered_at', 'exited_at', 'total_seconds', 'entry_side', 'gender_est', 'age_est']);
        $name = sprintf('rekap-cctv%s-%s-%s.csv', $cam ?? '', $range, substr($s['start'], 0, 10));

        return response()->streamDownload(function () use ($s, $visits, $range, $on) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $row = fn (array $cells) => fputcsv($out, array_map([$this, 'cell'], $cells), ';', '"', '');
            $min = fn ($sec) => $sec === null ? '-' : number_format(((float) $sec) / 60, 1, ',', '');
            $dec = fn ($v) => $v === null ? '-' : number_format((float) $v, 1, ',', '');
            $dining = $on('R2') || $on('R4') || $on('R7') || $on('R11');

            $row(['Rekap CCTV Restoran', StatsService::RANGES[$range], $s['start'].' s.d. '.$s['end']]);
            $row([]);
            $row(['Ringkasan', 'Nilai']);
            if ($on('R11')) {
                $row(['Pelanggan duduk', $s['customers']]);  // people seated at a table
                $row(['Meja terlayani', $s['parties']]);
                $row(['Orang per meja', $dec($s['avg_party'])]);
            }
            if ($on('R7')) {
                $row(['Rata-rata lama duduk (menit)', $min($s['avg_seated_seconds'])]);
            }
            if ($on('R4')) {
                $row(['Perputaran meja (kali)', $dec($s['table_use'])]);
            }
            if ($on('R2')) {
                $row(['Maks. orang bersamaan', $s['peak_people']]);
            }
            if ($on('R1')) {
                $row(['Kunjungan (orang masuk)', $s['visitors']]);
                $row(['Rata-rata lama tinggal (menit)', $min($s['avg_dwell_seconds'])]);
            }
            if ($on('R6')) {
                $row(['Rata-rata tunggu makanan (menit)', $min($s['avg_food_wait_seconds'])]);
            }
            if ($on('R14')) {
                $row(['Rata-rata meja dibersihkan (menit)', $min($s['avg_clean_seconds'])]);
            }
            if ($on('R28')) {
                $row(['Laki-laki', $s['gender']['male']]);
                $row(['Perempuan', $s['gender']['female']]);
                $row(['Tidak diketahui', $s['gender']['unknown']]);
                foreach (StatsService::AGES as $age) {
                    $row(['Usia: '.$age, $s['age'][$age]]);
                }
                $row(['Usia: tidak diketahui', $s['age']['unknown']]);
            }
            if ($on('D4')) {
                $row(['Piring keluar dari dapur', $s['kitchen']['plates']]);
                $row(['Rata-rata piring menunggu diantar (menit)', $min($s['kitchen']['avg_wait_seconds'])]);
            }
            if ($on('P1')) {
                foreach (['in' => 'masuk', 'out' => 'keluar'] as $dir => $label) {
                    foreach ($s['parking'][$dir] as $vehicle => $n) {
                        $row(["Kendaraan $label: $vehicle", $n]);
                    }
                }
            }

            // per hour / day: one column per shown feature
            $cols = array_filter([
                'Pelanggan duduk' => $on('R11') ? $s['seated_series']['people'] : null,
                'Meja terlayani' => $on('R11') ? $s['seated_series']['parties'] : null,
                'Masuk' => $on('R1') ? $s['series']['in'] : null, 'Keluar' => $on('R1') ? $s['series']['out'] : null,
                'Piring keluar' => $on('D4') ? $s['kitchen']['series'] : null,
                'Kendaraan masuk' => $on('P1') ? $s['parking']['series']['in'] : null,
                'Kendaraan keluar' => $on('P1') ? $s['parking']['series']['out'] : null,
            ], fn ($v) => $v !== null);
            if ($cols) {
                $row([]);
                $row([$s['bucket'] === 'hour' ? 'Jam' : 'Tanggal', ...array_keys($cols)]);
                foreach ($s['series']['labels'] as $i => $label) {
                    $row([$s['bucket'] === 'hour' ? "$label:00" : $label, ...array_map(fn ($c) => $c[$i], array_values($cols))]);
                }
            }
            if ($on('R1')) {
                $row([]);
                $row(['Pintu', 'Masuk', 'Keluar']);
                foreach ($s['doors'] as $d) {
                    $row([$d['door'], $d['in'], $d['out']]);
                }
            }
            if ($on('R11')) {
                $row([]);
                $row(array_merge(['Jumlah orang per meja', 'Meja terlayani'], $on('R6') ? ['Rata-rata tunggu makanan (menit)'] : []));
                foreach (StatsService::GROUPS as $key => $label) {
                    $row(array_merge([explode(' ', $label)[0], $s['groups'][$key]], $on('R6') ? [$min($s['wait_by_group'][$key])] : []));
                }
            }
            if ($dining) {
                $row([]);
                $row(array_merge(['Area', 'Meja terlayani', 'Rata-rata lama duduk (menit)'], $on('R6') ? ['Rata-rata tunggu makanan (menit)'] : []));
                foreach ($s['areas'] as $a) {
                    $row(array_merge([$a['area'], $a['sessions'], $min($a['avg_seated_seconds'])], $on('R6') ? [$min($a['avg_wait_seconds'])] : []));
                }
                // the parties behind every number above: check them against the restaurant's own order notes
                $row([]);
                $row(['Daftar meja terlayani: meja', 'Duduk', 'Pergi', 'Orang', 'Lama (menit)']);
                foreach ($s['session_list'] as $v) {
                    $row([$v['table'], $v['seated_at'], $v['left_at'] ?? '-', $v['party'],
                        $v['left_at'] ? $min(strtotime($v['left_at']) - strtotime($v['seated_at'])) : '-']);
                }
            }
            if ($on('R1')) {
                $row([]);
                $row(array_merge(['Daftar kunjungan: masuk', 'Keluar', 'Lama (menit)', 'Arah datang'], $on('R28') ? ['Gender (estimasi)', 'Usia (estimasi)'] : []));
                foreach ($visits as $v) {
                    $row(array_merge([$v->entered_at, $v->exited_at, $min($v->total_seconds), $v->entry_side ?? '-'], $on('R28')
                        ? [self::GENDER[$v->gender_est] ?? 'Tidak diketahui', ($v->age_est === 'lansia' ? 'dewasa' : $v->age_est) ?? 'Tidak diketahui']  // child / adult only since 2026-11-26
                        : []));
                }
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Spreadsheet formula injection guard for text cells (zone names are typed by people). */
    private function cell(mixed $value): mixed
    {
        // a lone "-" (no value) cannot start a formula
        return is_string($value) && $value !== '-' && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
