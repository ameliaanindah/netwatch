<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\SwitchModel;
use App\Models\SwitchLog;
use App\Models\SwitchDailySummary;
use App\Models\SwitchWeeklySummary;
use App\Models\SwitchMonthlySummary;
use App\Models\SwitchYearlySummary;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    /* ================================================================
       INDEX — halaman utama monitoring
       ================================================================ */
    public function index()
    {
        $now   = Carbon::now();
        $since = $now->copy()->subMinutes(30);

        $switches  = SwitchModel::with(['location', 'latestLog'])->get();
        $switchIds = $switches->pluck('id');

        $recentLogs = SwitchLog::whereIn('switch_id', $switchIds)
            ->where('checked_at', '>=', $since)
            ->get()
            ->groupBy('switch_id');

        $statusUpdates = [];
        foreach ($switches as $switch) {
            $logs      = $recentLogs->get($switch->id, collect());
            $latestLog = $switch->latestLog;

            $result = $this->detectAnomalyFromCollection($logs, $latestLog);

            $switch->display_status = strtoupper($result['status']);
            $switch->is_anomaly     = $result['anomaly'];
            $switch->last_check     = optional($latestLog)->checked_at;

            if ($switch->status !== strtolower($result['status'])) {
                $statusUpdates[$switch->id] = strtolower($result['status']);
            }
        }

        foreach ($statusUpdates as $id => $status) {
            SwitchModel::where('id', $id)->update(['status' => $status]);
        }

        $totalSwitch   = $switches->count();
        $countUp       = $switches->filter(fn($s) => $s->display_status === 'UP')->count();
        $countDown     = $switches->filter(fn($s) => $s->display_status === 'DOWN')->count();
        $countAnomaly  = $switches->filter(fn($s) => in_array($s->display_status, ['ANOMALY', 'ABNORMAL']))->count();
        $countDisabled = $switches->filter(fn($s) => !$s->is_active)->count();

        $locations = Location::with('switches')->orderBy('building')->orderBy('floor')->orderBy('room')->get();
        $switchMap = $switches->keyBy('id');

        foreach ($locations as $loc) {
            $loc->switches->each(function ($sw) use ($switchMap) {
                $processed = $switchMap->get($sw->id);
                if ($processed) {
                    $sw->display_status = $processed->display_status;
                    $sw->last_check     = $processed->last_check;
                    $sw->is_anomaly     = $processed->is_anomaly;
                }
            });
        }

        return view('admin.monitoring.index', compact(
            'locations', 'totalSwitch', 'countUp', 'countDown', 'countAnomaly', 'countDisabled'
        ));
    }

    /* ================================================================
       AJAX DETAIL — router utama
       ================================================================ */
    public function switchDetailAjax(Request $request, int $id)
    {
        try {
            $sw   = SwitchModel::with('location')->findOrFail($id);
            $mode = $request->query('mode', 'daily');

            return match ($mode) {
                'weekly'  => $this->responseWeekly($sw, $request),
                'monthly' => $this->responseMonthly($sw, $request),
                'yearly'  => $this->responseYearly($sw, $request),
                default   => $this->responseDaily($sw, $request),
            };

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['error' => true, 'message' => 'Switch tidak ditemukan'], 404);
        } catch (\Exception $e) {
            Log::error('MonitoringController error: ' . $e->getMessage() . ' | ' . $e->getFile() . ':' . $e->getLine());
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    /* ================================================================
       DAILY
       ================================================================ */
    private function responseDaily(SwitchModel $sw, Request $request): \Illuminate\Http\JsonResponse
    {
        $today   = Carbon::today();
        $minDate = $today->copy()->subDays(7);

        $requestedDate = $request->query('date');
        if ($requestedDate) {
            try { $date = Carbon::parse($requestedDate)->startOfDay(); }
            catch (\Exception $e) { $date = $today->copy(); }
            if ($date->gt($today))   $date = $today->copy()->startOfDay();
            if ($date->lt($minDate)) $date = $minDate->copy()->startOfDay();
        } else {
            $date = $today->copy()->startOfDay();
        }
        $isToday = $date->isSameDay($today);

        // Hari kemarin/lalu → coba dari daily_summary dulu
        if (!$isToday) {
            return $this->responseDailyFromSummary($sw, $date, $today);
        }

        // Hari ini → query langsung ke switch_logs (live)
        $logs = SwitchLog::where('switch_id', $sw->id)
            ->whereBetween('checked_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('checked_at', 'desc')
            ->get()
            ->map(fn($l) => [
                'id'         => $l->id,
                'status'     => $l->status,
                'latency'    => $l->latency,
                'checked_at' => optional($l->checked_at)->toIso8601String(),
            ])->toArray();

        $stats         = $this->calcStats($logs);
        $uptimePct     = $stats['total'] ? round($stats['up_count'] / $stats['total'] * 100, 1) : null;
        $incidents     = $this->calcIncidents($logs);
        $threshold     = $sw->threshold_latency ?? 150;
        $anomalyResult = $sw->detectAnomaly();
        $currentStatus = $sw->is_active ? strtolower($anomalyResult['status']) : 'disabled';
        $anomalyReason = $this->detectAnomalyReason($sw, $stats, $threshold);
        $nav           = $this->buildDailyNav($sw->id, $today, $date);

        return response()->json([
            'mode'           => 'daily',
            'switch'         => $this->switchPayload($sw, $currentStatus),
            'date'           => $date->toDateString(),
            'is_today'       => true,
            'logs'           => $logs,
            'stats'          => $stats,
            'uptime_pct'     => $uptimePct,
            'incidents'      => $incidents,
            'threshold'      => $threshold,
            'anomaly_reason' => $anomalyReason,
            'nav'            => $nav,
            'period_label'   => 'Hari Ini',
        ]);
    }

    /**
     * Daily historis: stats dari daily_summary, log raw untuk chart & incident.
     * Fallback ke raw query kalau summary belum ada.
     */
    private function responseDailyFromSummary(SwitchModel $sw, Carbon $date, Carbon $today): \Illuminate\Http\JsonResponse
    {
        $summary = SwitchDailySummary::where('switch_id', $sw->id)
            ->where('summary_date', $date->toDateString())
            ->first();

        if (!$summary) {
            return $this->responseDailyRaw($sw, $date, $today);
        }

        $stats = [
            'avg_latency'   => $summary->avg_latency,
            'min_latency'   => $summary->min_latency,
            'max_latency'   => $summary->max_latency,
            'packet_loss'   => $summary->total_pings
                ? round($summary->timeout_count / $summary->total_pings * 100, 1)
                : null,
            'total'         => $summary->total_pings,
            'timeout_count' => $summary->timeout_count,
            'up_count'      => $summary->up_count,
        ];
        $uptimePct = $summary->uptime_pct;

        // Log raw tetap diambil untuk chart per-jam, raw ping, dan incident table
        $logs = SwitchLog::where('switch_id', $sw->id)
            ->whereBetween('checked_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('checked_at', 'desc')
            ->get()
            ->map(fn($l) => [
                'id'         => $l->id,
                'status'     => $l->status,
                'latency'    => $l->latency,
                'checked_at' => optional($l->checked_at)->toIso8601String(),
            ])->toArray();

        $threshold     = $sw->threshold_latency ?? 150;
        $anomalyReason = $this->detectAnomalyReason($sw, $stats, $threshold);
        $incidents     = $this->calcIncidents($logs);
        $nav           = $this->buildDailyNav($sw->id, $today, $date);

        return response()->json([
            'mode'           => 'daily',
            'switch'         => $this->switchPayload($sw, strtolower($sw->status)),
            'date'           => $date->toDateString(),
            'is_today'       => false,
            'logs'           => $logs,
            'stats'          => $stats,
            'uptime_pct'     => $uptimePct,
            'incidents'      => $incidents,
            'threshold'      => $threshold,
            'anomaly_reason' => $anomalyReason,
            'nav'            => $nav,
            'period_label'   => $date->isoFormat('dddd, D MMM YYYY'),
        ]);
    }

    /* ================================================================
       WEEKLY
       ================================================================ */
    private function responseWeekly(SwitchModel $sw, Request $request): \Illuminate\Http\JsonResponse
    {
        $today = Carbon::today();

        if ($request->has('date')) {
            try {
                $hint = Carbon::parse($request->query('date'));
                $year = $hint->isoWeekYear();
                $week = $hint->isoWeek();
            } catch (\Exception $e) {
                $year = (int)($request->query('year', $today->isoWeekYear()));
                $week = (int)($request->query('week', $today->isoWeek()));
            }
        } else {
            $year = (int)($request->query('year', $today->isoWeekYear()));
            $week = (int)($request->query('week', $today->isoWeek()));
        }

        $monday = Carbon::now()->setISODate($year, $week)->startOfDay();
        if ($monday->gt($today)) {
            $monday = $today->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
            $year   = $monday->isoWeekYear();
            $week   = $monday->isoWeek();
        }
        $sunday        = $monday->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
        $endDisplay    = $sunday->gt($today) ? $today->copy() : $sunday->copy();
        $isCurrentWeek = $monday->isSameDay($today->copy()->startOfWeek(Carbon::MONDAY));

        // Chart per hari — dari daily_summary (bukan switch_logs)
        $dailySummaries = SwitchDailySummary::where('switch_id', $sw->id)
            ->whereBetween('summary_date', [$monday->toDateString(), $endDisplay->toDateString()])
            ->get()
            ->keyBy(fn($r) => $r->summary_date->toDateString());

        // Hari ini yang belum ada summary → inject live
        if ($isCurrentWeek && !$dailySummaries->has($today->toDateString())) {
            $this->injectTodayLive($sw->id, $today, $dailySummaries);
        }

        $chartData = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $monday->copy()->addDays($i);
            if ($day->gt($today)) {
                $chartData[] = ['label' => $day->isoFormat('ddd D/M'), 'date' => $day->toDateString(), 'avg' => null, 'min' => null, 'max' => null, 'uptime_pct' => null, 'total' => 0, 'is_future' => true];
                continue;
            }
            $s = $dailySummaries->get($day->toDateString());
            $chartData[] = [
                'label'      => $day->isoFormat('ddd D/M'),
                'date'       => $day->toDateString(),
                'avg'        => $s?->avg_latency,
                'min'        => $s?->min_latency,
                'max'        => $s?->max_latency,
                'uptime_pct' => $s?->uptime_pct,
                'total'      => $s?->total_pings ?? 0,
                'is_future'  => false,
            ];
        }

        // Stats agregat — dari weekly_summary kalau sudah ada, kalau tidak hitung dari daily
        $weeklySummary = SwitchWeeklySummary::where('switch_id', $sw->id)
            ->where('iso_year', $year)
            ->where('iso_week', $week)
            ->first();

        if ($weeklySummary && !$isCurrentWeek) {
            $stats = [
                'avg_latency'   => $weeklySummary->avg_latency,
                'min_latency'   => $weeklySummary->min_latency,
                'max_latency'   => $weeklySummary->max_latency,
                'packet_loss'   => $weeklySummary->total_pings
                    ? round($weeklySummary->timeout_count / $weeklySummary->total_pings * 100, 1)
                    : null,
                'total'         => $weeklySummary->total_pings,
                'timeout_count' => $weeklySummary->timeout_count,
                'up_count'      => $weeklySummary->up_count,
            ];
            $uptimePct = $weeklySummary->uptime_pct;
        } else {
            $stats     = $this->calcStatsFromDailySummaries($dailySummaries->values());
            $uptimePct = $stats['total'] ? round($stats['up_count'] / $stats['total'] * 100, 1) : null;
        }

        $threshold     = $sw->threshold_latency ?? 150;
        $anomalyReason = $this->detectAnomalyReason($sw, $stats, $threshold);
        $nav           = $this->buildWeeklyNav($sw->id, $today, $year, $week);

        return response()->json([
            'mode'            => 'weekly',
            'switch'          => $this->switchPayload($sw, strtolower($sw->status)),
            'year'            => $year,
            'week'            => $week,
            'is_current_week' => $isCurrentWeek,
            'week_start'      => $monday->toDateString(),
            'week_end'        => $endDisplay->toDateString(),
            'chart_data'      => $chartData,
            'stats'           => $stats,
            'uptime_pct'      => $uptimePct,
            'threshold'       => $threshold,
            'anomaly_reason'  => $anomalyReason,
            'nav'             => $nav,
            'period_label'    => $monday->isoFormat('D MMM') . ' – ' . $endDisplay->isoFormat('D MMM YYYY'),
            'nav_month'       => $monday->month,
            'nav_year'        => $monday->year,
        ]);
    }

    /* ================================================================
       MONTHLY
       ================================================================ */
    private function responseMonthly(SwitchModel $sw, Request $request): \Illuminate\Http\JsonResponse
    {
        $today = Carbon::today();
        $year  = (int)($request->query('year',  $today->year));
        $month = (int)($request->query('month', $today->month));

        if ($year > $today->year || ($year === $today->year && $month > $today->month)) {
            $year  = $today->year;
            $month = $today->month;
        }
        $isCurrentMonth = ($year === $today->year && $month === $today->month);

        $firstDay = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $capDay   = $isCurrentMonth ? $today->copy() : $firstDay->copy()->endOfMonth();

        // Stats — dari monthly_summary kalau bukan bulan ini
        if (!$isCurrentMonth) {
            $monthlySummary = SwitchMonthlySummary::where('switch_id', $sw->id)
                ->where('year', $year)->where('month', $month)
                ->first();
        } else {
            $monthlySummary = null;
        }

        if ($monthlySummary) {
            $stats = [
                'avg_latency'   => $monthlySummary->avg_latency,
                'min_latency'   => $monthlySummary->min_latency,
                'max_latency'   => $monthlySummary->max_latency,
                'packet_loss'   => $monthlySummary->total_pings
                    ? round($monthlySummary->timeout_count / $monthlySummary->total_pings * 100, 1)
                    : null,
                'total'         => $monthlySummary->total_pings,
                'timeout_count' => $monthlySummary->timeout_count,
                'up_count'      => $monthlySummary->up_count,
            ];
            $uptimePct = $monthlySummary->uptime_pct;
        } else {
            $dailies   = $this->getDailySummariesForMonth($sw->id, $year, $month, $today);
            $stats     = $this->calcStatsFromDailySummaries($dailies);
            $uptimePct = $stats['total'] ? round($stats['up_count'] / $stats['total'] * 100, 1) : null;
        }

        // Chart per minggu — dari daily_summary
        $dailySummaries = SwitchDailySummary::where('switch_id', $sw->id)
            ->whereBetween('summary_date', [$firstDay->toDateString(), $capDay->toDateString()])
            ->get()
            ->keyBy(fn($r) => $r->summary_date->toDateString());

        if ($isCurrentMonth && !$dailySummaries->has($today->toDateString())) {
            $this->injectTodayLive($sw->id, $today, $dailySummaries);
        }

        $weeks     = [];
        $cursor    = $firstDay->copy()->startOfWeek(Carbon::MONDAY);
        $weekIndex = 1;

        while ($cursor->lte($firstDay->copy()->endOfMonth())) {
            $wStartC = $cursor->lt($firstDay) ? $firstDay->copy()->startOfDay() : $cursor->copy()->startOfDay();
            $wEndC   = $cursor->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            if ($wEndC->gt($capDay)) $wEndC = $capDay->copy()->endOfDay();
            if ($wStartC->gt($capDay)) { $cursor->addWeek(); continue; }

            $weekDailies = $dailySummaries->filter(function ($s) use ($wStartC, $wEndC) {
                $d = $s->summary_date instanceof Carbon
                    ? $s->summary_date
                    : Carbon::parse($s->summary_date);
                return $d->between($wStartC, $wEndC);
            });

            $total   = $weekDailies->sum('total_pings');
            $upCount = $weekDailies->sum('up_count');
            $latAvg  = $weekDailies->whereNotNull('avg_latency')->pluck('avg_latency');

            $weeks[] = [
                'label'      => 'Mgg ke-' . $weekIndex,
                'week_start' => $wStartC->toDateString(),
                'week_end'   => $wEndC->toDateString(),
                'iso_week'   => $cursor->isoWeek(),
                'iso_year'   => $cursor->isoWeekYear(),
                'avg'        => $latAvg->count() ? round($latAvg->avg(), 1) : null,
                'min'        => $weekDailies->whereNotNull('min_latency')->min('min_latency'),
                'max'        => $weekDailies->whereNotNull('max_latency')->max('max_latency'),
                'uptime_pct' => $total ? round($upCount / $total * 100, 1) : null,
                'total'      => $total,
            ];
            $cursor->addWeek();
            $weekIndex++;
        }

        $threshold     = $sw->threshold_latency ?? 150;
        $anomalyReason = $this->detectAnomalyReason($sw, $stats, $threshold);
        $nav           = $this->buildMonthlyNav($sw->id, $year, $today, $year, $month);
        $monthNames    = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

        return response()->json([
            'mode'           => 'monthly',
            'switch'         => $this->switchPayload($sw, strtolower($sw->status)),
            'year'           => $year,
            'month'          => $month,
            'chart_data'     => $weeks,
            'stats'          => $stats,
            'uptime_pct'     => $uptimePct,
            'threshold'      => $threshold,
            'anomaly_reason' => $anomalyReason,
            'nav'            => $nav,
            'period_label'   => $monthNames[$month - 1] . ' ' . $year,
            'nav_year'       => $year,
        ]);
    }

    /* ================================================================
       YEARLY
       ================================================================ */
    private function responseYearly(SwitchModel $sw, Request $request): \Illuminate\Http\JsonResponse
    {
        $today = Carbon::today();
        $year  = (int)($request->query('year', $today->year));
        if ($year > $today->year) $year = $today->year;
        $isCurrentYear = ($year === $today->year);

        // Stats — dari yearly_summary kalau bukan tahun ini
        if (!$isCurrentYear) {
            $yearlySummary = SwitchYearlySummary::where('switch_id', $sw->id)
                ->where('year', $year)
                ->first();
        } else {
            $yearlySummary = null;
        }

        if ($yearlySummary) {
            $stats = [
                'avg_latency'   => $yearlySummary->avg_latency,
                'min_latency'   => $yearlySummary->min_latency,
                'max_latency'   => $yearlySummary->max_latency,
                'packet_loss'   => $yearlySummary->total_pings
                    ? round($yearlySummary->timeout_count / $yearlySummary->total_pings * 100, 1)
                    : null,
                'total'         => $yearlySummary->total_pings,
                'timeout_count' => $yearlySummary->timeout_count,
                'up_count'      => $yearlySummary->up_count,
            ];
            $uptimePct = $yearlySummary->uptime_pct;
        } else {
            $monthlies = SwitchMonthlySummary::where('switch_id', $sw->id)
                ->where('year', $year)
                ->get();
            $stats     = $this->calcStatsFromMonthlySummaries($monthlies);
            $uptimePct = $stats['total'] ? round($stats['up_count'] / $stats['total'] * 100, 1) : null;
        }

        // Chart per bulan — dari monthly_summary
        $monthlySummaries = SwitchMonthlySummary::where('switch_id', $sw->id)
            ->where('year', $year)
            ->get()
            ->keyBy('month');

        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $chartData  = [];

        for ($m = 1; $m <= 12; $m++) {
            $mStart = Carbon::createFromDate($year, $m, 1)->startOfDay();
            if ($mStart->gt($today)) {
                $chartData[] = ['label' => $monthNames[$m-1], 'month' => $m, 'avg' => null, 'min' => null, 'max' => null, 'uptime_pct' => null, 'total' => 0, 'is_future' => true];
                continue;
            }

            $s = $monthlySummaries->get($m);

            // Bulan ini yang belum ada summary → hitung dari daily
            if (!$s && $isCurrentYear && $m === $today->month) {
                $dailies = $this->getDailySummariesForMonth($sw->id, $year, $m, $today);
                $lv      = $dailies->whereNotNull('avg_latency')->pluck('avg_latency');
                $t       = $dailies->sum('total_pings');
                $u       = $dailies->sum('up_count');
                $chartData[] = [
                    'label'      => $monthNames[$m-1],
                    'month'      => $m,
                    'avg'        => $lv->count() ? round($lv->avg(), 1) : null,
                    'min'        => $dailies->whereNotNull('min_latency')->min('min_latency'),
                    'max'        => $dailies->whereNotNull('max_latency')->max('max_latency'),
                    'uptime_pct' => $t ? round($u / $t * 100, 1) : null,
                    'total'      => $t,
                    'is_future'  => false,
                ];
                continue;
            }

            $chartData[] = [
                'label'      => $monthNames[$m-1],
                'month'      => $m,
                'avg'        => $s?->avg_latency,
                'min'        => $s?->min_latency,
                'max'        => $s?->max_latency,
                'uptime_pct' => $s?->uptime_pct,
                'total'      => $s?->total_pings ?? 0,
                'is_future'  => false,
            ];
        }

        $threshold     = $sw->threshold_latency ?? 150;
        $anomalyReason = $this->detectAnomalyReason($sw, $stats, $threshold);
        $nav           = $this->buildYearlyNav($sw->id, $today, $year);

        return response()->json([
            'mode'           => 'yearly',
            'switch'         => $this->switchPayload($sw, strtolower($sw->status)),
            'year'           => $year,
            'chart_data'     => $chartData,
            'stats'          => $stats,
            'uptime_pct'     => $uptimePct,
            'threshold'      => $threshold,
            'anomaly_reason' => $anomalyReason,
            'nav'            => $nav,
            'period_label'   => 'Tahun ' . $year,
        ]);
    }

    /* ================================================================
       NAV BUILDERS
       ================================================================ */
    private function buildDailyNav(int $switchId, Carbon $today, Carbon $activeDate): array
    {
        $summaries = SwitchDailySummary::where('switch_id', $switchId)
            ->whereBetween('summary_date', [
                $today->copy()->subDays(29)->toDateString(),
                $today->copy()->subDay()->toDateString(),
            ])
            ->get()
            ->keyBy(fn($r) => $r->summary_date->toDateString());

        $nav = [];
        for ($i = 29; $i >= 0; $i--) {
            $d      = $today->copy()->subDays($i);
            $dayKey = $d->toDateString();

            if ($d->isSameDay($today)) {
                $row = SwitchLog::where('switch_id', $switchId)
                    ->whereDate('checked_at', $today)
                    ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as up_count', ['up'])
                    ->first();
                $total   = $row->total   ?? 0;
                $upCount = $row->up_count ?? 0;
                $nav[] = [
                    'type'       => 'day',
                    'date'       => $dayKey,
                    'label'      => 'Hari ini',
                    'short'      => $d->format('d/m'),
                    'uptime_pct' => $total ? round($upCount / $total * 100) : null,
                    'has_data'   => $total > 0,
                    'is_today'   => true,
                    'is_active'  => $d->isSameDay($activeDate),
                ];
                continue;
            }

            $s = $summaries->get($dayKey);
            $nav[] = [
                'type'       => 'day',
                'date'       => $dayKey,
                'label'      => $d->isoFormat('ddd, D MMM'),
                'short'      => $d->format('d/m'),
                'uptime_pct' => $s?->uptime_pct !== null ? round($s->uptime_pct) : null,
                'has_data'   => ($s?->total_pings ?? 0) > 0,
                'is_today'   => false,
                'is_active'  => $d->isSameDay($activeDate),
            ];
        }

        return $nav;
    }

    private function buildWeeklyNav(int $switchId, Carbon $today, int $activeYear, int $activeWeek): array
    {
        $currentMon = $today->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();

        $summaries = SwitchWeeklySummary::where('switch_id', $switchId)
            ->where('week_start', '>=', $currentMon->copy()->subWeeks(4)->toDateString())
            ->get()
            ->keyBy(fn($r) => $r->iso_year . '-' . $r->iso_week);

        $nav = [];
        for ($i = 4; $i >= 0; $i--) {
            $mon        = $currentMon->copy()->subWeeks($i);
            $sun        = $mon->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay();
            $sunC       = $sun->gt($today) ? $today->copy() : $sun->copy();
            $isoYear    = $mon->isoWeekYear();
            $isoWeek    = $mon->isoWeek();
            $key        = $isoYear . '-' . $isoWeek;
            $isCurrentW = $i === 0;

            if ($isCurrentW) {
                $weekDailies = SwitchDailySummary::where('switch_id', $switchId)
                    ->whereBetween('summary_date', [$mon->toDateString(), $today->toDateString()])
                    ->selectRaw('SUM(total_pings) as total, SUM(up_count) as up_count')
                    ->first();
                $total   = $weekDailies->total   ?? 0;
                $upCount = $weekDailies->up_count ?? 0;

                // Tambahkan hari ini live kalau belum ada summary-nya
                $hasTodaySummary = SwitchDailySummary::where('switch_id', $switchId)
                    ->where('summary_date', $today->toDateString())
                    ->exists();
                if (!$hasTodaySummary) {
                    $liveRow = SwitchLog::where('switch_id', $switchId)
                        ->whereDate('checked_at', $today)
                        ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as up_count', ['up'])
                        ->first();
                    $total   += $liveRow->total   ?? 0;
                    $upCount += $liveRow->up_count ?? 0;
                }
            } else {
                $s       = $summaries->get($key);
                $total   = $s?->total_pings ?? 0;
                $upCount = $s?->up_count    ?? 0;
            }

            $isCurrentWeek = $mon->isSameDay($today->copy()->startOfWeek(Carbon::MONDAY));
            $rangeLabel    = $isCurrentWeek
                ? $mon->isoFormat('D MMM') . ' – Hari ini'
                : $mon->isoFormat('D MMM') . ' – ' . $sunC->isoFormat('D MMM');

            $nav[] = [
                'type'       => 'week',
                'label'      => $rangeLabel,
                'short'      => 'W' . $isoWeek,
                'year'       => $isoYear,
                'week'       => $isoWeek,
                'week_start' => $mon->toDateString(),
                'week_end'   => $sunC->toDateString(),
                'has_data'   => $total > 0,
                'uptime_pct' => $total ? round($upCount / $total * 100) : null,
                'is_active'  => ($isoYear === $activeYear && $isoWeek === $activeWeek),
            ];
        }

        return $nav;
    }

    private function buildMonthlyNav(int $switchId, int $year, Carbon $today, int $activeYear, int $activeMonth): array
    {
        $maxMonth = ($year === $today->year) ? $today->month : 12;

        $summaries = SwitchMonthlySummary::where('switch_id', $switchId)
            ->where('year', $year)
            ->get()
            ->keyBy('month');

        $monthNames = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $monthFull  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        $nav        = [];

        for ($m = 1; $m <= $maxMonth; $m++) {
            $isCurrentMonth = ($year === $today->year && $m === $today->month);
            $s = $summaries->get($m);

            if ($isCurrentMonth || !$s) {
                $row     = SwitchDailySummary::where('switch_id', $switchId)
                    ->whereYear('summary_date', $year)
                    ->whereMonth('summary_date', $m)
                    ->selectRaw('SUM(total_pings) as total, SUM(up_count) as up_count')
                    ->first();
                $total   = $row->total   ?? 0;
                $upCount = $row->up_count ?? 0;

                // Bulan ini: tambahkan hari ini live
                if ($isCurrentMonth) {
                    $hasTodaySummary = SwitchDailySummary::where('switch_id', $switchId)
                        ->where('summary_date', $today->toDateString())
                        ->exists();
                    if (!$hasTodaySummary) {
                        $liveRow = SwitchLog::where('switch_id', $switchId)
                            ->whereDate('checked_at', $today)
                            ->selectRaw('COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as up_count', ['up'])
                            ->first();
                        $total   += $liveRow->total   ?? 0;
                        $upCount += $liveRow->up_count ?? 0;
                    }
                }
            } else {
                $total   = $s->total_pings;
                $upCount = $s->up_count;
            }

            $nav[] = [
                'type'       => 'month',
                'label'      => $monthFull[$m - 1],
                'short'      => $monthNames[$m - 1],
                'year'       => $year,
                'month'      => $m,
                'has_data'   => $total > 0,
                'uptime_pct' => $total ? round($upCount / $total * 100) : null,
                'is_active'  => ($year === $activeYear && $m === $activeMonth),
            ];
        }

        return $nav;
    }

    private function buildYearlyNav(int $switchId, Carbon $today, int $activeYear): array
    {
        $currentYear = $today->year;
        $years       = range(max(2022, $currentYear - 4), $currentYear);

        $summaries = SwitchYearlySummary::where('switch_id', $switchId)
            ->whereIn('year', $years)
            ->get()
            ->keyBy('year');

        return array_map(function ($y) use ($summaries, $activeYear, $today, $switchId) {
            $isCurrentYear = ($y === $today->year);
            $s = $summaries->get($y);

            if ($isCurrentYear || !$s) {
                $row     = SwitchMonthlySummary::where('switch_id', $switchId)
                    ->where('year', $y)
                    ->selectRaw('SUM(total_pings) as total, SUM(up_count) as up_count')
                    ->first();
                $total   = $row->total   ?? 0;
                $upCount = $row->up_count ?? 0;
            } else {
                $total   = $s->total_pings;
                $upCount = $s->up_count;
            }

            return [
                'type'       => 'year',
                'label'      => (string)$y,
                'short'      => (string)$y,
                'year'       => $y,
                'has_data'   => $total > 0,
                'uptime_pct' => $total ? round($upCount / $total * 100) : null,
                'is_active'  => ($y === $activeYear),
            ];
        }, $years);
    }

    /* ================================================================
       HELPERS PRIVATE
       ================================================================ */

    private function calcStatsFromDailySummaries($rows): array
    {
        $rows   = collect($rows);
        $latAvg = $rows->whereNotNull('avg_latency')->pluck('avg_latency');
        $total  = $rows->sum('total_pings');
        $to     = $rows->sum('timeout_count');

        return [
            'avg_latency'   => $latAvg->count() ? round($latAvg->avg(), 1) : null,
            'min_latency'   => $rows->whereNotNull('min_latency')->min('min_latency'),
            'max_latency'   => $rows->whereNotNull('max_latency')->max('max_latency'),
            'packet_loss'   => $total ? round($to / $total * 100, 1) : null,
            'total'         => $total,
            'timeout_count' => $to,
            'up_count'      => $rows->sum('up_count'),
        ];
    }

    private function calcStatsFromMonthlySummaries($rows): array
    {
        $rows   = collect($rows);
        $latAvg = $rows->whereNotNull('avg_latency')->pluck('avg_latency');
        $total  = $rows->sum('total_pings');
        $to     = $rows->sum('timeout_count');

        return [
            'avg_latency'   => $latAvg->count() ? round($latAvg->avg(), 1) : null,
            'min_latency'   => $rows->whereNotNull('min_latency')->min('min_latency'),
            'max_latency'   => $rows->whereNotNull('max_latency')->max('max_latency'),
            'packet_loss'   => $total ? round($to / $total * 100, 1) : null,
            'total'         => $total,
            'timeout_count' => $to,
            'up_count'      => $rows->sum('up_count'),
        ];
    }

    private function getDailySummariesForMonth(int $switchId, int $year, int $month, Carbon $today): \Illuminate\Support\Collection
    {
        $rows = SwitchDailySummary::where('switch_id', $switchId)
            ->whereYear('summary_date', $year)
            ->whereMonth('summary_date', $month)
            ->get();

        $isCurrentMonth = ($year === $today->year && $month === $today->month);
        if ($isCurrentMonth && !$rows->contains(fn($r) => Carbon::parse($r->summary_date)->isSameDay($today))) {
            $this->injectTodayLive($switchId, $today, $rows);
        }
        return $rows;
    }

    private function injectTodayLive(int $switchId, Carbon $today, &$collection): void
    {
        $logs = SwitchLog::where('switch_id', $switchId)
            ->whereDate('checked_at', $today)
            ->get();
        if ($logs->isEmpty()) return;

        $lats = $logs->whereNotNull('latency')->pluck('latency')->map(fn($v) => (float)$v);
        $t    = $logs->count();
        $u    = $logs->where('status', 'up')->count();

        $fakeRow = (object)[
            'summary_date'  => $today,
            'avg_latency'   => $lats->count() ? round($lats->avg(), 1) : null,
            'min_latency'   => $lats->count() ? $lats->min() : null,
            'max_latency'   => $lats->count() ? $lats->max() : null,
            'total_pings'   => $t,
            'up_count'      => $u,
            'down_count'    => $logs->where('status', 'down')->count(),
            'timeout_count' => $logs->filter(fn($l) => is_null($l->latency) || $l->status === 'down')->count(),
            'uptime_pct'    => $t ? round($u / $t * 100, 1) : null,
            'has_anomaly'   => false,
        ];

        if ($collection instanceof \Illuminate\Support\Collection) {
            $collection->push($fakeRow);
        } elseif (is_array($collection)) {
            $collection[] = $fakeRow;
        }
    }

    private function detectAnomalyFromCollection(\Illuminate\Support\Collection $logs, $latestLog): array
    {
        if (!$latestLog) {
            return ['anomaly' => false, 'status' => 'unknown'];
        }
        if ($logs->count() <= 1) {
            return ['anomaly' => false, 'status' => $latestLog->status];
        }
        $hasUp   = $logs->contains('status', 'up');
        $hasDown = $logs->contains('status', 'down');
        if ($hasUp && $hasDown) {
            return ['anomaly' => true, 'status' => 'abnormal'];
        }
        return ['anomaly' => false, 'status' => $latestLog->status];
    }

    private function calcStats(array $logs): array
    {
        $col        = collect($logs);
        $latencies  = $col->whereNotNull('latency')->pluck('latency')->map(fn($v) => (float)$v);
        $totalPings = count($logs);
        $timeouts   = $col->filter(fn($l) => is_null($l['latency']) || strtolower($l['status']) === 'down')->count();
        return [
            'avg_latency'   => $latencies->count() ? round($latencies->avg(), 1) : null,
            'min_latency'   => $latencies->count() ? $latencies->min() : null,
            'max_latency'   => $latencies->count() ? $latencies->max() : null,
            'packet_loss'   => $totalPings ? round($timeouts / $totalPings * 100, 1) : null,
            'total'         => $totalPings,
            'timeout_count' => $timeouts,
            'up_count'      => $col->filter(fn($l) => strtolower($l['status']) === 'up')->count(),
        ];
    }

    private function calcIncidents(array $logs): array
    {
        $chrono    = collect($logs)->sortBy('checked_at')->values();
        $incidents = [];
        $inDown    = false;
        $downStart = null;
        foreach ($chrono as $log) {
            $ls = strtolower($log['status'] ?? '');
            if (!$inDown && $ls === 'down') {
                $inDown = true; $downStart = $log['checked_at'];
            } elseif ($inDown && $ls === 'up') {
                $incidents[] = [
                    'start'    => $downStart,
                    'end'      => $log['checked_at'],
                    'duration' => $downStart ? Carbon::parse($log['checked_at'])->diffInSeconds(Carbon::parse($downStart)) : null,
                    'resolved' => true,
                ];
                $inDown = false; $downStart = null;
            }
        }
        if ($inDown && $downStart) {
            $incidents[] = [
                'start'    => $downStart,
                'end'      => null,
                'duration' => Carbon::now()->diffInSeconds(Carbon::parse($downStart)),
                'resolved' => false,
            ];
        }
        return $incidents;
    }

    private function detectAnomalyReason(SwitchModel $sw, array $stats, int $threshold): ?string
    {
        if (!$sw->is_active) return 'Switch dinonaktifkan.';
        $packetLoss = $stats['packet_loss']   ?? null;
        $avgLatency = $stats['avg_latency']   ?? null;
        $timeouts   = $stats['timeout_count'] ?? 0;
        $total      = $stats['total']         ?? 0;
        if ($packetLoss !== null && $packetLoss >= 50) return "Packet loss tinggi ({$packetLoss}%)";
        if ($avgLatency && $avgLatency > $threshold)   return "Latency melebihi threshold ({$avgLatency} ms > {$threshold} ms)";
        if ($timeouts > 3)                             return "Banyak timeout ({$timeouts}x dari {$total} ping)";
        return null;
    }

    private function responseDailyRaw(SwitchModel $sw, Carbon $date, Carbon $today): \Illuminate\Http\JsonResponse
    {
        $logs = SwitchLog::where('switch_id', $sw->id)
            ->whereBetween('checked_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->orderBy('checked_at', 'desc')
            ->get()
            ->map(fn($l) => [
                'id'         => $l->id,
                'status'     => $l->status,
                'latency'    => $l->latency,
                'checked_at' => optional($l->checked_at)->toIso8601String(),
            ])->toArray();

        $stats         = $this->calcStats($logs);
        $uptimePct     = $stats['total'] ? round($stats['up_count'] / $stats['total'] * 100, 1) : null;
        $incidents     = $this->calcIncidents($logs);
        $threshold     = $sw->threshold_latency ?? 150;
        $anomalyReason = $this->detectAnomalyReason($sw, $stats, $threshold);
        $nav           = $this->buildDailyNav($sw->id, $today, $date);

        return response()->json([
            'mode'           => 'daily',
            'switch'         => $this->switchPayload($sw, strtolower($sw->status)),
            'date'           => $date->toDateString(),
            'is_today'       => false,
            'logs'           => $logs,
            'stats'          => $stats,
            'uptime_pct'     => $uptimePct,
            'incidents'      => $incidents,
            'threshold'      => $threshold,
            'anomaly_reason' => $anomalyReason,
            'nav'            => $nav,
            'period_label'   => $date->isoFormat('dddd, D MMM YYYY'),
        ]);
    }

    private function switchPayload(SwitchModel $sw, string $status): array
    {
        return [
            'id'                => $sw->id,
            'code'              => $sw->code,
            'name'              => $sw->name,
            'ip'                => $sw->ip_address,
            'status'            => strtoupper($status),
            'threshold_latency' => $sw->threshold_latency ?? 150,
            'last_check'        => optional(SwitchLog::where('switch_id', $sw->id)->latest('checked_at')->first())?->checked_at?->toIso8601String(),
            'is_active'         => $sw->is_active,
            'location'          => $sw->location
                ? ['building' => $sw->location->building, 'floor' => $sw->location->floor, 'room' => $sw->location->room]
                : null,
        ];
    }
}
