<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dashboard numbers for one time range.
 * Rows are aggregated in PHP so the same code runs on MySQL and on SQLite in tests.
 * Visits = customers only (staff excluded). Groups = people seated together at one table (party_size).
 */
class StatsService
{
    public const RANGES = ['today' => 'Hari ini', 'yesterday' => 'Kemarin', '7d' => '7 hari terakhir', '30d' => '30 hari terakhir'];

    /** Age groups shown (R28): child / adult only since 2026-11-26. Rows stored as 'lansia' before that count as adult. */
    public const AGES = ['anak', 'dewasa'];

    private const AGE_STORED = ['anak' => ['anak'], 'dewasa' => ['dewasa', 'lansia']];

    /** party_size -> group kind */
    // user 2026-11-28: 3 or more people at one table is one bucket (5+ almost never seen); user 2026-12-14: labels say the
    // number of people at the table, not 'rombongan' (confusing). Keys stay as stored/returned to the pages.
    public const GROUPS = ['sendiri' => '1 orang', 'berdua' => '2 orang', 'rombongan' => '3 orang atau lebih'];

    public static function group(int $party): string
    {
        return match (true) {
            $party <= 1 => 'sendiri',
            $party === 2 => 'berdua',
            default => 'rombongan',
        };
    }

    /** @return array{0: string, 1: string, 2: string} start, end (exclusive), bucket */
    public function bounds(string $range, ?CarbonImmutable $now = null): array
    {
        $midnight = ($now ?? CarbonImmutable::now())->startOfDay();
        [$start, $end, $bucket] = match ($range) {
            'yesterday' => [$midnight->subDay(), $midnight, 'hour'],
            '7d' => [$midnight->subDays(6), $midnight->addDay(), 'day'],
            '30d' => [$midnight->subDays(29), $midnight->addDay(), 'day'],
            default => [$midnight, $midnight->addDay(), 'hour'],
        };

        return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $bucket];
    }

    /**
     * @param  array{0: string, 1: string}|null  $window  own start/end, used for the previous period (U9)
     * @param  int|null  $camera  one CCTV only (Laporan tab per CCTV, 2026-12-03); null = all CCTVs together
     */
    public function stats(string $range, ?CarbonImmutable $now = null, ?array $window = null, ?int $camera = null): array
    {
        [$start, $end, $bucket] = $this->bounds($range, $now);
        $previous = $window ? null : $this->previous($range, $now ?? CarbonImmutable::now(), $start, $end, $camera);
        [$start, $end] = $window ?? [$start, $end];
        $in = fn (string $table, string $col) => DB::table($table)->where($col, '>=', $start)->where($col, '<', $end)
            ->when($camera, fn ($q) => $q->where('camera_id', $camera));

        $visits = $in('visits', 'entered_at')->where('role', 'customer')
            ->get(['entered_at', 'exited_at', 'entry_side', 'gender_est', 'age_est', 'total_seconds']);

        if ($bucket === 'hour') {
            $labels = array_map(fn ($h) => sprintf('%02d', $h), range(0, 23));
            $key = fn (?string $at) => substr((string) $at, 11, 2);
        } else {
            $first = CarbonImmutable::parse($start);
            $labels = array_map(fn ($d) => $first->addDays($d)->format('Y-m-d'), range(0, $range === '7d' ? 6 : 29));
            $key = fn (?string $at) => substr((string) $at, 0, 10);
        }
        // Guests: counted at the door line when one is drawn (one person = one crossing, staff left out);
        // otherwise the guests seated at tables (party size): track pieces ("visits") double with every ID switch.
        $door = $in('line_crossings', 'crossed_at')->whereNotNull('door')->where('role', 'customer')->get(['direction', 'crossed_at']);
        $atDoor = $door->isNotEmpty();
        $perBucket = fn (Collection $rows, string $col) => array_map(fn ($l) => $rows->countBy(fn ($r) => $key($r->$col))->get($l, 0), $labels);
        $staff = $in('kitchen_staff', 'minute_at')->get(['minute_at', 'people_avg', 'people_max']);  // one row per minute
        $vehicles = $in('vehicle_crossings', 'crossed_at')->get(['vehicle', 'direction', 'crossed_at']);
        $passers = $in('passersby', 'passed_at')->get(['kind', 'passed_at', 'glanced', 'slowed', 'glance_known']);  // P10

        $allSessions = $in('table_sessions', 'seated_at')->get(['camera_id', 'table_zone', 'seated_at', 'left_at', 'party_size', 'area', 'wait_seconds',
            'clean_seconds', 'food_arrived_at', 'composition']);
        $sessions = $allSessions->whereNotNull('party_size'); // the engine saves the party size as people sit down
        $ins = $atDoor ? $door->where('direction', 'in')->countBy(fn ($c) => $key($c->crossed_at))
            : $sessions->groupBy(fn ($r) => $key($r->seated_at))->map->sum('party_size');
        $outs = $atDoor ? $door->where('direction', 'out')->countBy(fn ($c) => $key($c->crossed_at))
            : $sessions->whereNotNull('left_at')->groupBy(fn ($r) => $key($r->left_at))->map->sum('party_size');
        // all CCTVs together: meja_1 of CCTV 1 and meja_1 of CCTV 2 are two tables
        $multi = ! $camera && $allSessions->pluck('camera_id')->unique()->count() > 1;
        $tableOf = fn ($s) => $multi ? "{$s->table_zone} (CCTV {$s->camera_id})" : $s->table_zone;
        // R28/R29 per table session (issue #10): guests at the fullest moment, so a guest back from the toilet and
        // staff never count; seated guests whose gender / age was not read are 'unknown'
        $mixOf = fn ($s, array $keys) => array_sum(array_map(fn ($k) => (int) ((json_decode((string) $s->composition, true) ?: [])[$k] ?? 0), $keys));
        $count = fn (array $keys, ?Collection $rows = null) => ($rows ?? $sessions)->sum(fn ($s) => $mixOf($s, $keys));
        $perHour = fn (array $keys) => array_map(fn ($l) => $sessions->filter(fn ($s) => $key($s->seated_at) === $l)->sum(fn ($s) => $mixOf($s, $keys)), $labels);
        $seatedPeople = (int) $sessions->sum('party_size');
        $male = $count(['male']);
        $female = $count(['female']);
        $avgOrNull = fn (Collection $rows, string $col) => ($v = $rows->whereNotNull($col)->avg($col)) === null ? null : round((float) $v, 1);
        // D11 / P9: busiest hour of the day over the whole range (07:00 any day counts as 07), [hour, value] or null
        $peak = function (Collection $byHour, string $as) {
            $top = $byHour->filter(fn ($v) => $v > 0)->sortDesc();

            return $top->isEmpty() ? null : ['hour' => (string) $top->keys()->first(), $as => $top->first()];
        };
        $hourOf = fn (?string $at) => substr((string) $at, 11, 2);
        $seated = fn ($s) => $s->left_at
            ? CarbonImmutable::parse($s->left_at)->diffInSeconds(CarbonImmutable::parse($s->seated_at), true) : null;
        $byGroup = $sessions->groupBy(fn ($s) => self::group((int) $s->party_size));
        // D1: average people in the kitchen per hour/day (null = no minute recorded)
        $staffSeries = array_map(fn ($l) => ($v = $staff->filter(fn ($r) => $key($r->minute_at) === $l)->avg('people_avg')) === null
            ? null : round((float) $v, 1), $labels);
        // D13: guests seated at every dining CCTV (not only this tab's camera) per kitchen person, same hour/day
        $allSeated = DB::table('table_sessions')->where('seated_at', '>=', $start)->where('seated_at', '<', $end)
            ->whereNotNull('party_size')->get(['seated_at', 'party_size']);
        $guests = array_map(fn ($l) => (int) $allSeated->filter(fn ($r) => $key($r->seated_at) === $l)->sum('party_size'), $labels);

        $s = [
            'range' => $range, 'start' => $start, 'end' => $end, 'bucket' => $bucket, 'previous' => $previous,
            // R6: tables that got food vs not seen yet (still waiting, or plate not recognised), fastest / slowest wait
            'food' => ['served' => $allSessions->whereNotNull('wait_seconds')->count(), 'not_seen' => $allSessions->whereNull('wait_seconds')->count(),
                'fastest_seconds' => ($v = $allSessions->whereNotNull('wait_seconds')->min('wait_seconds')) === null ? null : (float) $v,
                'slowest_seconds' => ($v = $allSessions->whereNotNull('wait_seconds')->max('wait_seconds')) === null ? null : (float) $v],
            // R29: guests per hour/day by age group and gender (same data as R28)
            'mix' => [
                'age' => array_map(fn ($a) => $perHour(self::AGE_STORED[$a]), array_combine(self::AGES, self::AGES)),
                'gender' => ['male' => $perHour(['male']), 'female' => $perHour(['female'])],
            ],
            'visitors' => $atDoor ? $door->where('direction', 'in')->count() : $seatedPeople,
            'visitors_source' => $atDoor ? 'pintu' : 'duduk',
            'peak_people' => $this->peak($visits),
            'avg_dwell_seconds' => round((float) $visits->avg('total_seconds'), 1),
            'gender' => ['male' => $male, 'female' => $female, 'unknown' => max(0, $seatedPeople - $male - $female)],
            'age' => array_merge($ages = array_map(fn ($a) => $count(self::AGE_STORED[$a]), array_combine(self::AGES, self::AGES)),
                ['unknown' => max(0, $seatedPeople - array_sum($ages))]),
            // Kitchen (people only since 6 Dec 2026): D1 staff per hour/day, D2 minutes nobody was seen, D13 load
            'kitchen' => [
                'staff_series' => $staffSeries,
                'load' => ['guests' => $guests, 'staff' => $staffSeries,
                    'per_staff' => array_map(fn ($g, $st) => $st ? round($g / $st, 1) : null, $guests, $staffSeries)],
                'staff_avg' => $avgOrNull($staff, 'people_avg'),
                'staff_max' => $staff->isEmpty() ? null : (int) $staff->max('people_max'),
                'empty_minutes' => $staff->where('people_max', 0)->count(),
                'empty_series' => $perBucket($staff->where('people_max', 0), 'minute_at'),
                'peak_hour' => $peak($staff->groupBy(fn ($r) => $hourOf($r->minute_at))->map(fn ($g) => round((float) $g->avg('people_avg'), 1)), 'avg')],
            // Parking gate (P1): vehicles in / out, per type and per hour/day
            'parking' => [
                'full_alerts' => $in('alerts', 'created_at')->where('type', 'parking_full')->count(),  // P3
                'after_hours_alerts' => $in('alerts', 'created_at')->where('type', 'parking_after_hours')->count(),  // P7
                'peak_hour' => $peak($vehicles->where('direction', 'in')->countBy(fn ($r) => $hourOf($r->crossed_at)), 'count'),  // P9
                'in' => $vehicles->where('direction', 'in')->countBy('vehicle')->sortDesc()->all(),
                'out' => $vehicles->where('direction', 'out')->countBy('vehicle')->sortDesc()->all(),
                'series' => ['in' => $perBucket($vehicles->where('direction', 'in'), 'crossed_at'),
                    'out' => $perBucket($vehicles->where('direction', 'out'), 'crossed_at')],
                // P10 street funnel: passed the restaurant -> looked at it (riders / pedestrians only) -> slowed -> drove in
                'funnel' => ['passed' => $passers->count(), 'glance_known' => $passers->where('glance_known', 1)->count(),
                    'glanced' => $passers->where('glanced', 1)->count(), 'slowed' => $passers->where('slowed', 1)->count(),
                    'entered' => $vehicles->where('direction', 'in')->count(),
                    'kinds' => $passers->countBy('kind')->sortDesc()->all(), 'series' => $perBucket($passers, 'passed_at')],
            ],
            'series' => [
                'labels' => $labels,
                'in' => array_map(fn ($l) => $ins->get($l, 0), $labels),
                'out' => array_map(fn ($l) => $outs->get($l, 0), $labels),
            ],
            'entry_sides' => $visits->countBy(fn ($v) => $v->entry_side ?? '?'),
            'doors' => $in('line_crossings', 'crossed_at')->whereNotNull('door')->where('role', 'customer')->get(['door', 'direction'])
                ->groupBy('door')
                ->map(fn (Collection $rows, $door) => [
                    'door' => $door,
                    'in' => $rows->where('direction', 'in')->count(),
                    'out' => $rows->where('direction', 'out')->count(),
                ])->sortByDesc(fn ($d) => $d['in'] + $d['out'])->values(),
            'groups' => array_merge(
                array_map(fn ($k) => $byGroup->get($k, collect())->count(), array_combine(array_keys(self::GROUPS), array_keys(self::GROUPS))),
                ['total' => $sessions->count()],
            ),
            'wait_by_group' => array_map(fn ($k) => $avgOrNull($byGroup->get($k, collect()), 'wait_seconds'),
                array_combine(array_keys(self::GROUPS), array_keys(self::GROUPS))),
            'areas' => $sessions->groupBy(fn ($s) => $s->area ?? '?')
                ->map(fn (Collection $rows, $area) => [
                    'area' => $area,
                    'sessions' => $rows->count(),
                    'avg_seated_seconds' => ($v = $rows->map($seated)->filter(fn ($x) => $x !== null)->avg()) === null ? null : round((float) $v, 1),
                    'avg_wait_seconds' => $avgOrNull($rows, 'wait_seconds'),
                ])->sortBy([['sessions', 'desc'], ['area', 'asc']])->values(),
            // Per table, busiest first. Sessions still seated count as use; their duration comes when they leave.
            'tables' => $allSessions->groupBy($tableOf)
                ->map(fn (Collection $rows, $table) => [
                    'table' => $table,
                    'area' => $rows->last()->area,
                    'sessions' => $rows->count(),
                    'avg_seated_seconds' => ($v = $rows->map($seated)->filter(fn ($x) => $x !== null)->avg()) === null ? null : round((float) $v, 1),
                    'avg_wait_seconds' => $avgOrNull($rows, 'wait_seconds'),
                ])->sort(fn ($a, $b) => $b['sessions'] <=> $a['sessions'] ?: strnatcmp($a['table'], $b['table']))  // meja_2 before meja_10
                ->values(),
            'avg_party' => $avgOrNull($sessions, 'party_size'), // R11
            // 'Pelanggan' = people who sat at a table (user 2026-11-28: the restaurant notes people per order;
            // someone walking in and out is not a new customer). Tables still taken count already.
            'customers' => (int) $sessions->sum('party_size'),
            'parties' => $sessions->count(),
            'table_use' => ($n = $sessions->map($tableOf)->unique()->count()) ? round($sessions->count() / $n, 1) : null,
            'seated_series' => ['parties' => $perBucket($sessions, 'seated_at'),
                'people' => array_map(fn ($l) => (int) $sessions->filter(fn ($r) => $key($r->seated_at) === $l)->sum('party_size'), $labels)],
            // evidence behind every number: the parties of the range (Laporan: click an hour)
            'session_list' => $sessions->sortBy('seated_at')->take(500)->map(fn ($r) => ['table' => $tableOf($r),
                'seated_at' => (string) $r->seated_at, 'left_at' => $r->left_at === null ? null : (string) $r->left_at,
                'party' => (int) $r->party_size])->values()->all(),
            'avg_food_wait_seconds' => $avgOrNull($allSessions, 'wait_seconds'), // includes tables still eating
            'avg_clean_seconds' => $avgOrNull($allSessions, 'clean_seconds'), // R14: only tables left with plates
            'avg_seated_seconds' => ($v = $allSessions->map($seated)->filter(fn ($x) => $x !== null)->avg()) === null ? null : round((float) $v, 1),
        ];
        if ($previous) {  // not for the previous period itself
            $s['insights'] = $this->insights($s);
        }

        return $s;
    }

    /** "12 mnt" / "1.5 jam": same as durText in the pages */
    public static function duration(?float $sec): string
    {
        return $sec === null ? '-' : ($sec < 60 ? round($sec).' dtk' : ($sec < 3600 ? round($sec / 60).' mnt' : number_format($sec / 3600, 1).' jam'));
    }

    /**
     * "Yang perlu diketahui" (Laporan + PDF): plain sentences from the dining numbers, each one checkable below it.
     * bucket = index of the busiest hour/day, so the page can open the tables behind it. Only seated-customer
     * features (R11/R7/R4), which are ready; html is built from numbers and escaped table names only.
     *
     * @return list<array{html: string, bucket: ?int, note?: bool}>
     */
    public function insights(array $s): array
    {
        if (! $s['parties']) {
            return [['kind' => 'note', 'title' => 'Catatan', 'big' => null, 'html' => 'Belum ada pelanggan duduk pada rentang ini.', 'bucket' => null, 'note' => true]];
        }
        $people = $s['seated_series']['people'];
        $parties = $s['seated_series']['parties'];
        $top = array_keys($people, max($people))[0];
        $label = $s['series']['labels'][$top];
        // kind/title/big: the Laporan card (title, one big value, then the sentence); html alone: the PDF
        $span = $s['bucket'] === 'hour' ? sprintf('%s:00–%02d:00', $label, (int) $label + 1)
            : implode('/', array_reverse(explode('-', substr($label, 5))));
        $when = ($s['bucket'] === 'hour' ? 'jam ' : 'tanggal ').$span;
        $out = [['kind' => 'peak', 'title' => $s['bucket'] === 'hour' ? 'Jam paling ramai' : 'Hari paling ramai', 'big' => $span,
            'html' => "Paling ramai {$when}: <b>{$parties[$top]} meja terlayani, {$people[$top]} orang</b>. Atur jumlah pelayan di jam ini.",
            'bucket' => $top]];
        // no comparison with the previous period here (user 2026-12-03)
        $g = $s['groups'];
        $best = 'sendiri';
        foreach (array_keys(self::GROUPS) as $k) {
            $best = $g[$k] > $g[$best] ? $k : $best;  // tie: the smaller size, as listed
        }
        // no percentages (user 2026-12-03): numbers from the camera are estimates, not exact shares
        $out[] = ['kind' => 'group', 'title' => 'Paling sering datang', 'big' => self::GROUPS[$best],
            'html' => 'Paling sering satu meja berisi <b>'.e(self::GROUPS[$best])."</b>: {$g[$best]} dari {$g['total']} meja terlayani.",
            'bucket' => null];
        if ($t = $s['tables'][0] ?? null) {
            $out[] = ['kind' => 'table', 'title' => 'Meja paling sering dipakai', 'big' => preg_replace('/^meja_/', 'Meja ', $t['table']),
                'html' => e(preg_replace('/^meja_/', 'Meja ', $t['table'])).' paling sering dipakai: <b>'.$t['sessions'].' kali</b>'
                .($t['avg_seated_seconds'] ? ', rata-rata '.self::duration($t['avg_seated_seconds']) : '').'.', 'bucket' => null];
        }
        if ($s['parties'] < 5) {
            $out[] = ['kind' => 'note', 'title' => 'Catatan', 'big' => null,
                'html' => "Data masih sedikit ({$s['parties']} meja terlayani): anggap sebagai gambaran awal.", 'bucket' => null, 'note' => true];
        }

        return $out;
    }

    /**
     * U9: the same numbers for the period before. Today/yesterday = same weekday last week (restaurants are busier on
     * some days), 7/30 days = the 7/30 days before. Cut at the same time of day, so a half-finished today is fair.
     */
    private function previous(string $range, CarbonImmutable $now, string $start, string $end, ?int $camera): array
    {
        $back = $range === '30d' ? 30 : 7;
        $to = min(CarbonImmutable::parse($end), $now)->subDays($back);
        $p = $this->stats($range, $now, [CarbonImmutable::parse($start)->subDays($back)->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')], $camera);

        return [
            'label' => match ($range) { '7d' => 'dari 7 hari sebelumnya', '30d' => 'dari 30 hari sebelumnya', default => 'dari minggu lalu' },
            'visitors' => $p['visitors'], 'avg_food_wait_seconds' => $p['avg_food_wait_seconds'],
            'customers' => $p['customers'], 'parties' => $p['parties'], 'avg_party' => $p['avg_party'],
            'avg_seated_seconds' => $p['avg_seated_seconds'], 'avg_clean_seconds' => $p['avg_clean_seconds'],
            'vehicles_in' => array_sum($p['parking']['in']),
        ];
    }

    private function peak(Collection $visits): int
    {
        $events = [];
        foreach ($visits as $v) {
            $events[] = [$v->entered_at, 1];
            if ($v->exited_at) {
                $events[] = [$v->exited_at, -1];
            }
        }
        usort($events, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]); // same second: leave before enter
        $now = $max = 0;
        foreach ($events as [, $step]) {
            $max = max($max, $now += $step);
        }

        return $max;
    }
}
