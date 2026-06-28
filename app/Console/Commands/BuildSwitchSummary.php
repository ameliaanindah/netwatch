<?php

namespace App\Console\Commands;

use App\Models\SwitchModel;
use App\Models\SwitchLog;
use App\Models\SwitchDailySummary;
use App\Models\SwitchWeeklySummary;
use App\Models\SwitchMonthlySummary;
use App\Models\SwitchYearlySummary;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

class BuildSwitchSummary extends Command
{
    /**
     * php artisan summary:build                      → kemarin (default)
     * php artisan summary:build --date=2025-06-01    → hari spesifik
     * php artisan summary:build --month=2025-05      → seluruh bulan Mei 2025
     * php artisan summary:build --year=2025          → seluruh tahun 2025
     * php artisan summary:build --all                → rebuild semua dari awal (hati-hati)
     */
    protected $signature = 'summary:build
                            {--date=   : Satu hari spesifik (YYYY-MM-DD)}
                            {--month=  : Satu bulan (YYYY-MM)}
                            {--year=   : Satu tahun (YYYY)}
                            {--all     : Rebuild semua data dari awal}';

    protected $description = 'Bangun/update summary table harian, mingguan, bulanan, tahunan';

    public function handle(): void
    {
        $switches = SwitchModel::pluck('id');

        if ($this->option('all')) {
            $this->buildAll($switches);
            return;
        }

        if ($month = $this->option('month')) {
            // --month=2025-05  → bangun seluruh bulan itu
            $start = Carbon::parse($month . '-01')->startOfMonth();
            $end   = $start->copy()->endOfMonth();
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $this->buildDailyForDate($switches, $d->copy());
            }
            $this->buildWeeklyForMonth($switches, $start);
            $this->buildMonthlyForMonth($switches, $start->year, $start->month);
            $this->buildYearlyForYear($switches, $start->year);
            $this->info('Selesai rebuild bulan ' . $start->format('F Y'));
            return;
        }

        if ($year = $this->option('year')) {
            // --year=2025 → bangun seluruh tahun
            $y = (int) $year;
            for ($m = 1; $m <= 12; $m++) {
                $start = Carbon::createFromDate($y, $m, 1);
                if ($start->gt(Carbon::today())) break;

                for ($d = $start->copy(); $d->month === $m && $d->lte(Carbon::today()); $d->addDay()) {
                    $this->buildDailyForDate($switches, $d->copy());
                }
                $this->buildWeeklyForMonth($switches, $start);
                $this->buildMonthlyForMonth($switches, $y, $m);
            }
            $this->buildYearlyForYear($switches, $y);
            $this->info('Selesai rebuild tahun ' . $y);
            return;
        }

        // Default: satu hari (kemarin atau --date)
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))
            : Carbon::yesterday();

        $this->buildDailyForDate($switches, $date);
        $this->buildWeeklyContaining($switches, $date);
        $this->buildMonthlyForMonth($switches, $date->year, $date->month);
        $this->buildYearlyForYear($switches, $date->year);

        $this->info('Selesai build summary untuk ' . $date->toDateString());
    }

    // ──────────────────────────────────────────────────────────────────
    //  BUILD ALL (dari log paling awal sampai sekarang)
    // ──────────────────────────────────────────────────────────────────
    private function buildAll(Collection $switches): void
    {
        $earliest = SwitchLog::min('checked_at');
        if (!$earliest) {
            $this->warn('Tidak ada data log sama sekali.');
            return;
        }

        $start = Carbon::parse($earliest)->startOfDay();
        $end   = Carbon::yesterday()->endOfDay();

        $this->info('Rebuild semua dari ' . $start->toDateString() . ' s/d ' . $end->toDateString());
        $bar = $this->output->createProgressBar($start->diffInDays($end) + 1);

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $this->buildDailyForDate($switches, $d->copy());
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();

        // Weekly, monthly, yearly — dari tahun pertama sampai tahun sekarang
        for ($y = $start->year; $y <= Carbon::today()->year; $y++) {
            for ($m = 1; $m <= 12; $m++) {
                $mo = Carbon::createFromDate($y, $m, 1);
                if ($mo->gt(Carbon::today())) break;
                $this->buildWeeklyForMonth($switches, $mo);
                $this->buildMonthlyForMonth($switches, $y, $m);
            }
            $this->buildYearlyForYear($switches, $y);
        }

        $this->info('Selesai rebuild semua summary.');
    }

    // ──────────────────────────────────────────────────────────────────
    //  DAILY — satu tanggal
    // ──────────────────────────────────────────────────────────────────
    private function buildDailyForDate(Collection $switchIds, Carbon $date): void
    {
        // Ambil semua log hari itu sekaligus, lalu groupBy switch_id
        $allLogs = SwitchLog::whereIn('switch_id', $switchIds)
            ->whereDate('checked_at', $date)
            ->get()
            ->groupBy('switch_id');

        foreach ($switchIds as $id) {
            $logs = $allLogs->get($id, collect());
            if ($logs->isEmpty()) continue;

            $latencies    = $logs->whereNotNull('latency')->pluck('latency')->map(fn($v) => (float)$v);
            $total        = $logs->count();
            $upCount      = $logs->where('status', 'up')->count();
            $downCount    = $logs->where('status', 'down')->count();
            $timeoutCount = $logs->filter(fn($l) => is_null($l->latency) || $l->status === 'down')->count();
            $hasAnomaly   = $upCount > 0 && $downCount > 0; // bolak-balik = anomaly

            SwitchDailySummary::updateOrCreate(
                ['switch_id' => $id, 'summary_date' => $date->toDateString()],
                [
                    'avg_latency'   => $latencies->count() ? round($latencies->avg(), 1) : null,
                    'min_latency'   => $latencies->count() ? $latencies->min() : null,
                    'max_latency'   => $latencies->count() ? $latencies->max() : null,
                    'total_pings'   => $total,
                    'up_count'      => $upCount,
                    'down_count'    => $downCount,
                    'timeout_count' => $timeoutCount,
                    'uptime_pct'    => $total ? round($upCount / $total * 100, 1) : null,
                    'has_anomaly'   => $hasAnomaly,
                ]
            );
        }
    }

    // ──────────────────────────────────────────────────────────────────
    //  WEEKLY — semua minggu dalam satu bulan
    // ──────────────────────────────────────────────────────────────────
    private function buildWeeklyForMonth(Collection $switchIds, Carbon $monthDate): void
    {
        $firstDay = $monthDate->copy()->startOfMonth();
        $lastDay  = $monthDate->copy()->endOfMonth();

        // Kumpulkan semua minggu yang menyentuh bulan ini
        $weeks = [];
        $cursor = $firstDay->copy()->startOfWeek(Carbon::MONDAY);
        while ($cursor->lte($lastDay)) {
            $weeks[] = [
                'monday' => $cursor->copy(),
                'sunday' => $cursor->copy()->endOfWeek(Carbon::SUNDAY),
            ];
            $cursor->addWeek();
        }

        foreach ($weeks as $week) {
            $this->buildWeeklyForRange($switchIds, $week['monday'], $week['sunday']);
        }
    }

    private function buildWeeklyContaining(Collection $switchIds, Carbon $date): void
    {
        $monday = $date->copy()->startOfWeek(Carbon::MONDAY);
        $sunday = $date->copy()->endOfWeek(Carbon::SUNDAY);
        $this->buildWeeklyForRange($switchIds, $monday, $sunday);
    }

    private function buildWeeklyForRange(Collection $switchIds, Carbon $monday, Carbon $sunday): void
    {
        $capSunday = $sunday->gt(Carbon::today()) ? Carbon::today()->endOfDay() : $sunday->copy()->endOfDay();

        // Ambil semua log minggu ini sekaligus dari daily summary (sudah lebih kecil)
        $dailies = SwitchDailySummary::whereIn('switch_id', $switchIds)
            ->whereBetween('summary_date', [$monday->toDateString(), $capSunday->toDateString()])
            ->get()
            ->groupBy('switch_id');

        $isoYear = $monday->isoWeekYear();
        $isoWeek = $monday->isoWeek();

        foreach ($switchIds as $id) {
            $rows = $dailies->get($id, collect());
            if ($rows->isEmpty()) continue;

            $latAvg = $rows->whereNotNull('avg_latency')->pluck('avg_latency');

            SwitchWeeklySummary::updateOrCreate(
                ['switch_id' => $id, 'iso_year' => $isoYear, 'iso_week' => $isoWeek],
                [
                    'week_start'    => $monday->toDateString(),
                    'week_end'      => $capSunday->toDateString(),
                    'avg_latency'   => $latAvg->count()    ? round($latAvg->avg(), 1) : null,
                    'min_latency'   => $rows->whereNotNull('min_latency')->min('min_latency'),
                    'max_latency'   => $rows->whereNotNull('max_latency')->max('max_latency'),
                    'total_pings'   => $rows->sum('total_pings'),
                    'up_count'      => $rows->sum('up_count'),
                    'down_count'    => $rows->sum('down_count'),
                    'timeout_count' => $rows->sum('timeout_count'),
                    'uptime_pct'    => $rows->sum('total_pings')
                        ? round($rows->sum('up_count') / $rows->sum('total_pings') * 100, 1)
                        : null,
                    'anomaly_days'  => $rows->where('has_anomaly', true)->count(),
                ]
            );
        }
    }

    // ──────────────────────────────────────────────────────────────────
    //  MONTHLY — satu bulan
    // ──────────────────────────────────────────────────────────────────
    private function buildMonthlyForMonth(Collection $switchIds, int $year, int $month): void
    {
        // Baca dari daily summary — tidak perlu sentuh switch_logs sama sekali
        $dailies = SwitchDailySummary::whereIn('switch_id', $switchIds)
            ->whereYear('summary_date', $year)
            ->whereMonth('summary_date', $month)
            ->get()
            ->groupBy('switch_id');

        foreach ($switchIds as $id) {
            $rows = $dailies->get($id, collect());
            if ($rows->isEmpty()) continue;

            $latAvg = $rows->whereNotNull('avg_latency')->pluck('avg_latency');

            SwitchMonthlySummary::updateOrCreate(
                ['switch_id' => $id, 'year' => $year, 'month' => $month],
                [
                    'avg_latency'   => $latAvg->count()    ? round($latAvg->avg(), 1) : null,
                    'min_latency'   => $rows->whereNotNull('min_latency')->min('min_latency'),
                    'max_latency'   => $rows->whereNotNull('max_latency')->max('max_latency'),
                    'total_pings'   => $rows->sum('total_pings'),
                    'up_count'      => $rows->sum('up_count'),
                    'down_count'    => $rows->sum('down_count'),
                    'timeout_count' => $rows->sum('timeout_count'),
                    'uptime_pct'    => $rows->sum('total_pings')
                        ? round($rows->sum('up_count') / $rows->sum('total_pings') * 100, 1)
                        : null,
                    'anomaly_days'  => $rows->where('has_anomaly', true)->count(),
                    'total_days'    => $rows->count(),
                ]
            );
        }
    }

    // ──────────────────────────────────────────────────────────────────
    //  YEARLY — satu tahun
    // ──────────────────────────────────────────────────────────────────
    private function buildYearlyForYear(Collection $switchIds, int $year): void
    {
        // Baca dari monthly summary
        $monthlies = SwitchMonthlySummary::whereIn('switch_id', $switchIds)
            ->where('year', $year)
            ->get()
            ->groupBy('switch_id');

        foreach ($switchIds as $id) {
            $rows = $monthlies->get($id, collect());
            if ($rows->isEmpty()) continue;

            $latAvg = $rows->whereNotNull('avg_latency')->pluck('avg_latency');

            SwitchYearlySummary::updateOrCreate(
                ['switch_id' => $id, 'year' => $year],
                [
                    'avg_latency'    => $latAvg->count()    ? round($latAvg->avg(), 1) : null,
                    'min_latency'    => $rows->whereNotNull('min_latency')->min('min_latency'),
                    'max_latency'    => $rows->whereNotNull('max_latency')->max('max_latency'),
                    'total_pings'    => $rows->sum('total_pings'),
                    'up_count'       => $rows->sum('up_count'),
                    'down_count'     => $rows->sum('down_count'),
                    'timeout_count'  => $rows->sum('timeout_count'),
                    'uptime_pct'     => $rows->sum('total_pings')
                        ? round($rows->sum('up_count') / $rows->sum('total_pings') * 100, 1)
                        : null,
                    'anomaly_months' => $rows->where('anomaly_days', '>', 0)->count(),
                    'total_months'   => $rows->count(),
                ]
            );
        }
    }
}
