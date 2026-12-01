<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Telegram bot text: replies to commands and the messages it sends by itself
 * (late food, engine offline, daily report). Sending happens in `php artisan rcis:bot`.
 * Only numbers, table names and times: no photos, no people.
 */
class TelegramBot
{
    public const HELP = "Perintah RCIS:\n"
        ."/status - kondisi sekarang\n"
        ."/tugas - meja yang perlu diurus\n"
        ."/rekap - rekap hari ini\n"
        ."/meja 2 - riwayat meja 2 hari ini\n"
        ."/bersih - meja yang sudah dibersihkan hari ini\n"
        ."/diam 30 - matikan peringatan 30 menit\n"
        .'/bantuan - daftar perintah';

    private array $lateFood = [];   // table name => true, alerted while it still waits

    private array $notGreeted = []; // R13: table name => true, alerted while still not greeted

    private array $full = [];       // R18: CCTV number => alerted for this full spell

    private array $fullSince = [];  // R18: CCTV number => first check that saw every table taken

    private array $noStaff = [];    // R19: CCTV number => alerted for this spell without staff

    /** R18: every table taken this long counts as full (a guest standing up for a moment does not free the room). */
    private const FULL_HOLD_SECONDS = 120;

    private array $offline = []; // CCTV number => true while its engine is offline (alerted once)

    private ?CarbonImmutable $mutedUntil = null;

    private ?CarbonImmutable $startedAt = null; // first check: the engine gets offline_minutes to write before "offline"

    public function __construct(private StatsService $stats) {}

    private function cfg(string $key): mixed
    {
        return config("services.telegram.$key");
    }

    /** Ongoing features (config rcis.features ready=false) send nothing and are left out of the replies. */
    private function on(string $code): bool
    {
        return config("rcis.features.ruang_makan.$code.ready", true);
    }

    public function reply(string $text, CarbonImmutable $now): string
    {
        $parts = preg_split('/\s+/', trim($text));
        $cmd = strtolower(explode('@', $parts[0])[0]); // "/status@NamaBot" in groups
        $arg = $parts[1] ?? null;

        return match ($cmd) {
            '/status' => $this->status($now),
            '/tugas' => $this->tasks($now),
            '/rekap' => $this->report($now),
            '/meja' => $this->table($arg, $now),
            '/bersih' => $this->cleaning($now),
            '/diam' => $this->mute((int) ($arg ?: 30), $now),
            default => self::HELP,
        };
    }

    /** R15: tables seen wiped today (src/rcis/cleaning.py) and windows that ended without enough of them. */
    private function cleaning(CarbonImmutable $now): string
    {
        $day = [$now->startOfDay()->format('Y-m-d H:i:s'), $now->endOfDay()->format('Y-m-d H:i:s')];
        $done = DB::table('cleaning_events')->whereBetween('started_at', $day)->orderBy('started_at')->get();
        $missed = DB::table('alerts')->where('type', 'cleaning_missed')->whereBetween('created_at', $day)->pluck('zone_name');
        if ($done->isEmpty() && $missed->isEmpty()) {
            return 'Belum ada kegiatan bersih meja yang terdeteksi hari ini. Jadwal diatur di dashboard (CCTV ruang makan, fitur R15).';
        }
        $lines = $done->groupBy('schedule')->map(fn ($rows, $name) => "🧽 $name: ".$rows->map(fn ($r) => str_replace('meja_', 'Meja ', $r->table_zone)
            .' '.substr($r->started_at, 11, 5))->join(', '))->values();
        foreach ($missed as $name) {
            $lines[] = "⚠️ $name: sampai batas waktu belum cukup meja terdeteksi dibersihkan.";
        }

        return "Bersih meja hari ini\n".$lines->join("\n");
    }

    /** @return string[] messages to send now */
    public function due(CarbonImmutable $now): array
    {
        $out = [];
        $muted = $this->mutedUntil && $now->lt($this->mutedUntil);
        // CCTV 1 plus every CCTV set up in the dashboard: a dead kitchen or parking engine must be noticed too
        $cams = DB::table('cameras')->where('enabled', true)->pluck('id')->push(1)->unique()->sort();
        $rows = DB::table('live_status')->whereIn('id', $cams)->get()->keyBy('id');
        $live = $rows->get(1);

        $this->startedAt ??= $now;
        $grace = $this->startedAt->diffInMinutes($now, true) >= $this->cfg('offline_minutes');
        $open = $now->hour >= $this->cfg('open_hour') && $now->hour < $this->cfg('close_hour');
        foreach ($cams as $n) {
            $row = $rows->get($n);
            $stale = $grace && (! $row || CarbonImmutable::parse($row->updated_at)->diffInMinutes($now, true) >= $this->cfg('offline_minutes'));
            if ($stale && $open && empty($this->offline[$n])) {
                $this->offline[$n] = true;
                $since = $row ? CarbonImmutable::parse($row->updated_at)->format('H:i') : '?';
                if (! $muted) {
                    $out[] = $this->kept($now, 'engine_offline', null, "🔌 CCTV $n: mesin/kamera offline sejak $since. Cek MacBook dan kamera.", $n);
                }
            } elseif (! $stale && ! empty($this->offline[$n])) {
                unset($this->offline[$n]);
                if (! $muted) {
                    $out[] = $this->kept($now, 'engine_online', null, "✅ CCTV $n: mesin online lagi.", $n);
                }
            }
        }

        $tables = $this->tables($live, $now);
        $waiting = [];
        foreach ($tables as $t) {
            if ($this->on('R6') && $t['status'] === 'menunggu_makanan' && $t['minutes'] >= $this->cfg('food_late_minutes')) {
                $waiting[$t['name']] = true;
                if (! isset($this->lateFood[$t['name']]) && ! $muted) {
                    $out[] = $this->kept($now, 'food_late', $t['name'], "⚠️ {$t['name']}: menunggu makanan {$t['minutes']} menit.");
                }
            }
        }
        $this->lateFood = $muted ? $this->lateFood : $waiting; // muted: alert after the mute if still late

        $ungreeted = [];
        foreach (array_filter($tables, fn ($t) => $this->on('R13') && $this->ungreeted($t)) as $t) {
            $ungreeted[$t['name']] = true;
            if (! isset($this->notGreeted[$t['name']]) && ! $muted) {
                $out[] = $this->kept($now, 'not_greeted', $t['name'], "👋 {$t['name']}: tamu belum disapa {$t['minutes']} menit.");
            }
        }
        $this->notGreeted = $muted ? $this->notGreeted : $ungreeted;

        // R18 / R19 per dining-room CCTV, named as in the dashboard (e.g. "Floor A"), only where the feature is ticked
        foreach ($this->diningCameras() as $n => $c) {
            $row = DB::table('live_status')->where('id', $n)->first();
            $name = $c['name'] ?: "CCTV $n";
            $all = $this->tables($row, $now);
            $isFull = $this->on('R18') && $c['ticks']('R18') && $all && ! array_filter($all, fn ($t) => $t['status'] === 'kosong');
            $this->fullSince[$n] = $isFull ? ($this->fullSince[$n] ?? $now) : null;
            $full = $isFull && $this->fullSince[$n]->diffInSeconds($now, true) >= self::FULL_HOLD_SECONDS;
            if ($full && empty($this->full[$n]) && ! $muted) {
                $out[] = $this->kept($now, 'restaurant_full', null, "🈵 $name penuh: ".count($all).' dari '.count($all).' meja terisi.', $n);
            }
            $this->full[$n] = $muted ? ($this->full[$n] ?? false) : $full;

            $absent = (int) ((json_decode($row->counts_json ?? 'null', true) ?: [])['staff_absent_seconds'] ?? 0);
            $noStaff = $this->on('R19') && $c['ticks']('R19') && $absent >= 60 * $this->cfg('no_staff_minutes');
            if ($noStaff && empty($this->noStaff[$n]) && ! $muted) {
                $out[] = $this->kept($now, 'no_staff', null, "🧑‍🍳 $name tanpa pelayan ".intdiv($absent, 60).' menit, padahal ada tamu duduk.', $n);
            }
            $this->noStaff[$n] = $muted ? ($this->noStaff[$n] ?? false) : $noStaff;
        }

        [$h, $m] = array_map('intval', explode(':', $this->cfg('report_at')));
        if ($now->gte($now->setTime($h, $m)) && Cache::add('telegram-report-'.$now->toDateString(), 1, 172800)) {
            $out[] = $this->report($now);
        }

        return $out;
    }

    /** Dining-room CCTVs switched on: number => name + which features are ticked. CCTV 1 not set up yet = all features. */
    private function diningCameras(): array
    {
        $rows = DB::table('cameras')->get()->keyBy('id');
        $out = [];
        foreach ($rows as $id => $r) {
            if ($r->enabled && $r->location === 'ruang_makan') {
                $f = json_decode($r->features ?? '[]', true) ?: [];
                $out[(int) $id] = ['name' => $r->name, 'ticks' => fn ($code) => in_array($code, $f, true)];
            }
        }
        if (! $rows->has(1)) {
            $out[1] = ['name' => null, 'ticks' => fn ($code) => true];
        }
        ksort($out);

        return $out;
    }

    /** Sent alert = also a row in `alerts`, so the Peringatan page shows what reached Telegram (no photo: made from numbers). */
    private function kept(CarbonImmutable $now, string $type, ?string $zone, string $text, int $cam = 1): string
    {
        DB::table('alerts')->insert(['camera_id' => $cam, 'type' => $type, 'zone_name' => $zone, 'created_at' => $now->format('Y-m-d H:i:s')]);

        return $text;
    }

    /** R13: guests seated greet_minutes or longer and no waiter has stopped at the table (no 'greeted' key = old engine). */
    private function ungreeted(array $t): bool
    {
        return $t['status'] !== 'kosong' && ! ($t['greeted'] ?? true) && $t['minutes'] >= $this->cfg('greet_minutes');
    }

    /** Tables from the engine's last live write, with minutes since seated at $now. */
    private function tables(?object $live, CarbonImmutable $now): array
    {
        if (! $live) {
            return [];
        }
        $age = max(0, CarbonImmutable::parse($live->updated_at)->diffInSeconds($now, false));

        return array_map(fn ($t) => $t + ['minutes' => intdiv((int) $t['seated_seconds'] + (int) $age, 60)],
            json_decode($live->tables_json ?? '[]', true) ?: []);
    }

    private function status(CarbonImmutable $now): string
    {
        $live = DB::table('live_status')->where('id', 1)->first();
        if (! $live) {
            return 'Belum ada data dari mesin. Pastikan mesin CCTV sudah jalan.';
        }
        $tables = $this->tables($live, $now);
        $busy = count(array_filter($tables, fn ($t) => $t['status'] !== 'kosong'));
        $updated = CarbonImmutable::parse($live->updated_at);
        $engine = $updated->diffInMinutes($now, true) >= $this->cfg('offline_minutes')
            ? 'OFFLINE sejak '.$updated->format('H:i') : 'online';

        return "📍 Sekarang ({$now->format('H:i')})\n"
            ."Orang di dalam: {$live->people_now}\n"
            ."Meja terisi: $busy dari ".count($tables)."\n"
            .($this->on('R6') ? "Menunggu makanan: {$live->tables_waiting_food}\n" : '')
            ."Mesin: $engine";
    }

    private function tasks(CarbonImmutable $now): string
    {
        $live = DB::table('live_status')->where('id', 1)->first();
        $tables = $this->tables($live, $now);
        $rows = array_filter($tables, fn ($t) => $this->on('R6') && $t['status'] === 'menunggu_makanan');
        $greet = array_filter($tables, fn ($t) => $this->on('R13') && $this->ungreeted($t));
        usort($rows, fn ($a, $b) => $b['minutes'] <=> $a['minutes']);
        if (! $rows && ! $greet) {
            return '✅ Tidak ada meja yang menunggu makanan.';
        }
        $late = $this->cfg('food_late_minutes');

        return "Tugas sekarang:\n".implode("\n", array_merge(
            array_map(fn ($t) => "👋 {$t['name']}: belum disapa {$t['minutes']} mnt", $greet),
            array_map(fn ($t) => ($t['minutes'] >= $late ? '🔴' : '🟠')." {$t['name']}: menunggu makanan {$t['minutes']} mnt", $rows)));
    }

    public function report(CarbonImmutable $now): string
    {
        $s = $this->stats->stats('today', $now);
        $last = $this->stats->stats('today', $now->subWeek());
        $series = $s['series'];
        $peak = $series['in'] ? max($series['in']) : 0;
        $busiest = $peak ? $series['labels'][array_search($peak, $series['in'], true)].':00 ('.$peak.' orang)' : '-';
        $top = collect($s['tables'])->first();
        $wait = $s['avg_food_wait_seconds'] === null ? '-' : round($s['avg_food_wait_seconds'] / 60).' mnt';
        $day = $now->locale('id');

        return "📊 Rekap {$day->translatedFormat('l, j M Y')} (s.d. {$now->format('H:i')})\n"
            .($this->on('R1') ? "Pengunjung: {$s['visitors']} ({$day->translatedFormat('l')} lalu: {$last['visitors']})\nJam tersibuk: $busiest\n" : '')
            ."Pelanggan duduk: {$s['customers']} orang ({$s['parties']} kunjungan meja)\n"
            .'Meja dipakai: '.collect($s['tables'])->sum('sessions')." kali\n"
            .($this->on('R6') ? "Rata-rata tunggu makanan: $wait\n".$this->score($s['service'], $last['service']['score'], $day->translatedFormat('l')) : '')
            .'Meja paling sering: '.($top ? "{$top['table']} ({$top['sessions']} kali)" : '-');
    }

    /** R24: "Skor layanan: 78/100 (Rabu lalu: 82), terendah: tamu disapa" */
    private function score(array $sv, ?int $last, string $weekday): string
    {
        if ($sv['score'] === null) {
            return "Skor layanan: -\n";
        }
        $names = ['food' => 'tunggu makanan', 'greet' => 'tamu disapa', 'clean' => 'meja dibersihkan'];
        $parts = array_filter(array_intersect_key($sv, $names), fn ($v) => $v !== null);
        $weakest = $names[array_search(min($parts), $parts, true)];

        return "Skor layanan: {$sv['score']}/100 ($weekday lalu: ".($last ?? '-')."), terendah: $weakest\n";
    }

    private function table(?string $arg, CarbonImmutable $now): string
    {
        if (! $arg) {
            return 'Tulis nomor meja, contoh: /meja 2';
        }
        $name = ctype_digit($arg) ? "meja_$arg" : $arg;
        $rows = DB::table('table_sessions')->where('table_zone', $name)
            ->where('seated_at', '>=', $now->startOfDay()->format('Y-m-d H:i:s'))->orderBy('seated_at')->get();
        if ($rows->isEmpty()) {
            return "$name belum dipakai hari ini.";
        }
        $time = fn (?string $at) => $at ? CarbonImmutable::parse($at)->format('H:i') : null;

        return "Riwayat $name hari ini:\n".$rows->map(fn ($r) => '• duduk '.$time($r->seated_at)
            .' · makanan '.($r->wait_seconds === null ? 'belum' : round($r->wait_seconds / 60).' mnt')
            .' · '.($r->left_at ? 'pergi '.$time($r->left_at) : 'masih duduk')
            .($r->party_size ? " · {$r->party_size} orang" : ''))->implode("\n");
    }

    private function mute(int $minutes, CarbonImmutable $now): string
    {
        $minutes = max(1, min($minutes, 720));
        $this->mutedUntil = $now->addMinutes($minutes);

        return "🔕 Peringatan dimatikan $minutes menit (sampai {$this->mutedUntil->format('H:i')}). Laporan harian tetap dikirim.";
    }
}
