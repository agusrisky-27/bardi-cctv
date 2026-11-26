<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Unduh rekap": one CSV per time range (summary, in/out per hour/day, doors, groups, areas, every visit).
 * Semicolon separator + decimal comma + UTF-8 BOM so it opens in columns in Excel/Numbers with Indonesian settings.
 */
class ExportController extends Controller
{
    private const GENDER = ['male' => 'Laki-laki', 'female' => 'Perempuan'];

    public function __invoke(Request $request, StatsService $service): StreamedResponse
    {
        $range = $request->validate(['range' => ['nullable', Rule::in(array_keys(StatsService::RANGES))]])['range'] ?? 'today';
        $s = $service->stats($range);
        $visits = DB::table('visits')->where('role', 'customer')
            ->where('entered_at', '>=', $s['start'])->where('entered_at', '<', $s['end'])
            ->orderBy('entered_at')->get(['entered_at', 'exited_at', 'total_seconds', 'entry_side', 'gender_est', 'age_est']);
        $name = sprintf('rekap-cctv-%s-%s.csv', $range, substr($s['start'], 0, 10));

        return response()->streamDownload(function () use ($s, $visits, $range) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $row = fn (array $cells) => fputcsv($out, array_map([$this, 'cell'], $cells), ';', '"', '');
            $min = fn ($sec) => number_format(((float) $sec) / 60, 1, ',', '');

            $row(['Rekap CCTV Restoran', StatsService::RANGES[$range], $s['start'].' s.d. '.$s['end']]);
            $row([]);
            $row(['Ringkasan', 'Nilai']);
            $row(['Kunjungan (orang masuk)', $s['visitors']]);
            $row(['Maks. orang bersamaan', $s['peak_people']]);
            $row(['Rata-rata lama tinggal (menit)', $min($s['avg_dwell_seconds'])]);
            $row(['Rombongan (sesi meja)', $s['groups']['total']]);
            $row(['Rata-rata tunggu makanan (menit)', $s['avg_food_wait_seconds'] === null ? '-' : $min($s['avg_food_wait_seconds'])]);
            $row(['Rata-rata meja dibersihkan (menit)', $s['avg_clean_seconds'] === null ? '-' : $min($s['avg_clean_seconds'])]);
            $row(['Laki-laki', $s['gender']['male']]);
            $row(['Perempuan', $s['gender']['female']]);
            $row(['Tidak diketahui', $s['gender']['unknown']]);
            foreach (StatsService::AGES as $age) {
                $row(['Usia: '.$age, $s['age'][$age]]);
            }
            $row(['Usia: tidak diketahui', $s['age']['unknown']]);
            $row(['Piring keluar dari dapur', $s['kitchen']['plates']]);
            $row(['Rata-rata piring menunggu diantar (menit)', $s['kitchen']['avg_wait_seconds'] === null ? '-' : $min($s['kitchen']['avg_wait_seconds'])]);
            foreach (['in' => 'masuk', 'out' => 'keluar'] as $dir => $label) {
                foreach ($s['parking'][$dir] as $vehicle => $n) {
                    $row(["Kendaraan $label: $vehicle", $n]);
                }
            }
            $row([]);
            $row([$s['bucket'] === 'hour' ? 'Jam' : 'Tanggal', 'Masuk', 'Keluar', 'Piring keluar', 'Kendaraan masuk', 'Kendaraan keluar']);
            foreach ($s['series']['labels'] as $i => $label) {
                $row([$s['bucket'] === 'hour' ? "$label:00" : $label, $s['series']['in'][$i], $s['series']['out'][$i],
                    $s['kitchen']['series'][$i], $s['parking']['series']['in'][$i], $s['parking']['series']['out'][$i]]);
            }
            $row([]);
            $row(['Pintu', 'Masuk', 'Keluar']);
            foreach ($s['doors'] as $d) {
                $row([$d['door'], $d['in'], $d['out']]);
            }
            $row([]);
            $row(['Jenis rombongan', 'Rombongan', 'Rata-rata tunggu makanan (menit)']);
            foreach (StatsService::GROUPS as $key => $label) {
                $wait = $s['wait_by_group'][$key];
                $row([explode(' ', $label)[0], $s['groups'][$key], $wait === null ? '-' : $min($wait)]);
            }
            $row([]);
            $row(['Area', 'Rombongan', 'Rata-rata lama duduk (menit)', 'Rata-rata tunggu makanan (menit)']);
            foreach ($s['areas'] as $a) {
                $row([$a['area'], $a['sessions'], $a['avg_seated_seconds'] === null ? '-' : $min($a['avg_seated_seconds']),
                    $a['avg_wait_seconds'] === null ? '-' : $min($a['avg_wait_seconds'])]);
            }
            $row([]);
            $row(['Daftar kunjungan: masuk', 'Keluar', 'Lama (menit)', 'Arah datang', 'Gender (estimasi)', 'Usia (estimasi)']);
            foreach ($visits as $v) {
                $row([$v->entered_at, $v->exited_at, $min($v->total_seconds), $v->entry_side ?? '-',
                    self::GENDER[$v->gender_est] ?? 'Tidak diketahui', ($v->age_est === 'lansia' ? 'dewasa' : $v->age_est) ?? 'Tidak diketahui']);  // child / adult only since 2026-11-26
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
