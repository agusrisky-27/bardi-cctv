<?php

namespace App\Http\Controllers;

use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Unduh rekap": one CSV per time range (summary, per hour/day, sides, laptop, every visit).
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
            ->orderBy('entered_at')->get(['entered_at', 'exited_at', 'total_seconds', 'entry_side', 'gender_est']);
        $name = sprintf('rekap-cctv-%s-%s.csv', $range, substr($s['start'], 0, 10));

        return response()->streamDownload(function () use ($s, $visits, $range) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $row = fn (array $cells) => fputcsv($out, array_map([$this, 'cell'], $cells), ';', '"', '');
            $min = fn ($sec) => number_format(((float) $sec) / 60, 1, ',', '');

            $row(['Rekap CCTV Analitik', StatsService::RANGES[$range], $s['start'].' s.d. '.$s['end']]);
            $row([]);
            $row(['Ringkasan', 'Nilai']);
            $row(['Kunjungan (orang masuk)', $s['visitors']]);
            $row(['Maks. orang bersamaan', $s['peak_people']]);
            $row(['Rata-rata lama di ruangan (menit)', $min($s['avg_dwell_seconds'])]);
            $row(['Total pakai laptop (menit)', $min($s['laptop']['total_seconds'])]);
            $row(['Orang yang pakai laptop', $s['laptop']['people']]);
            $row(['Laki-laki', $s['gender']['male']]);
            $row(['Perempuan', $s['gender']['female']]);
            $row(['Tidak diketahui', $s['gender']['unknown']]);
            $row([]);
            $row([$s['bucket'] === 'hour' ? 'Jam' : 'Tanggal', 'Kunjungan']);
            foreach ($s['series']['labels'] as $i => $label) {
                $row([$s['bucket'] === 'hour' ? "$label:00" : $label, $s['series']['values'][$i]]);
            }
            $row([]);
            $row(['Area', 'Orang', 'Menit']);
            foreach ($s['zones'] as $z) {
                $row([$z['zone'], $z['people'], $min($z['total_seconds'])]);
            }
            $row([]);
            $row(['Pakai laptop: ID sementara', 'Mulai', 'Sesi', 'Menit']);
            foreach ($s['laptop']['per_person'] as $p) {
                $row(['#'.$p['track_id'], $p['first_at'], $p['sessions'], $min($p['seconds'])]);
            }
            $row([]);
            $row(['Daftar kunjungan: masuk', 'Keluar', 'Lama (menit)', 'Arah datang', 'Gender (estimasi)']);
            foreach ($visits as $v) {
                $row([$v->entered_at, $v->exited_at, $min($v->total_seconds), $v->entry_side ?? '-',
                    self::GENDER[$v->gender_est] ?? 'Tidak diketahui']);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Spreadsheet formula injection guard for text cells (zone names are typed by people). */
    private function cell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
