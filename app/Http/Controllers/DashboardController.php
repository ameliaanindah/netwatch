<?php

namespace App\Http\Controllers;

use App\Models\SwitchModel;
use App\Models\Location;
use App\Models\SwitchLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        $now   = Carbon::now();
        $today = Carbon::today();
        $since = $now->copy()->subMinutes(30);

        // ── 1. Load semua switch (tanpa logs dulu) ──────────────────
        $switches = SwitchModel::with(['location', 'latestLog'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $switchIds = $switches->pluck('id');

        // ── 2. Load logs 30 menit terakhir SEKALIGUS (untuk detectAnomaly) ──
        $recentLogs = SwitchLog::whereIn('switch_id', $switchIds)
            ->where('checked_at', '>=', $since)
            ->get()
            ->groupBy('switch_id');

        // ── 3. Proses detectAnomaly tanpa query tambahan ────────────
        $statusUpdates = []; // kumpulkan dulu, batch update setelahnya

        foreach ($switches as $switch) {
            $logs      = $recentLogs->get($switch->id, collect());
            $latestLog = $switch->latestLog;

            // Deteksi anomaly dari collection (tanpa query DB)
            $result = $this->detectAnomalyFromCollection($logs, $latestLog);

            $switch->display_status = strtoupper($result['status']);
            $switch->is_anomaly     = $result['anomaly'];
            $switch->last_check     = optional($latestLog)->checked_at;

            // Kumpulkan untuk batch update
            if ($switch->status !== strtolower($result['status'])) {
                $statusUpdates[$switch->id] = strtolower($result['status']);
            }
        }

        // ── 4. Batch update status ke DB (1 query, bukan N query) ───
        foreach ($statusUpdates as $id => $status) {
            SwitchModel::where('id', $id)->update(['status' => $status]);
        }

        // ── 5. Stat cards ────────────────────────────────────────────
        $totalSwitch  = $switches->count();
        $switchUp     = $switches->filter(fn($s) => $s->display_status === 'UP')->count();
        $switchDown   = $switches->filter(fn($s) => $s->display_status === 'DOWN')->count();
        $switchAnomal = $switches->filter(fn($s) => $s->display_status === 'ANOMALY')->count();

        // ── 6. Mini stats hari ini — pakai aggregasi DB, bukan load semua ──
        $totalChecks = SwitchLog::whereDate('checked_at', $today)->count();
        $failChecks  = SwitchLog::whereDate('checked_at', $today)->where('status', 'down')->count();
        $avgLatency  = SwitchLog::whereDate('checked_at', $today)->where('status', 'up')->avg('latency');
        $uptimeRate  = $totalChecks > 0
            ? round(($totalChecks - $failChecks) / $totalChecks * 100, 1)
            : 0;

        // ── 7. Uptime bar 24 jam — pakai aggregasi per jam di DB ────
        $uptimeBar = $this->buildUptimeBar($today, $switchIds);

        // ── 8. Lokasi + switch (untuk tabel monitoring) ─────────────
        $locations = Location::with('switches')->orderBy('building')->orderBy('floor')->orderBy('room')->get();

        // Load latency terbaru per switch (1 query)
        $latestUpLogs = SwitchLog::whereIn('switch_id', $switchIds)
            ->where('status', 'up')
            ->orderBy('checked_at', 'desc')
            ->get()
            ->unique('switch_id')
            ->keyBy('switch_id');

        $switchMap = $switches->keyBy('id');
        foreach ($locations as $loc) {
            $loc->switches->each(function ($sw) use ($switchMap, $latestUpLogs) {
                $processed = $switchMap->get($sw->id);
                if ($processed) {
                    $sw->display_status   = $processed->display_status;
                    $sw->last_check       = $processed->last_check;
                    $sw->latest_latency   = optional($latestUpLogs->get($sw->id))->latency;
                }
            });
        }

        // ── 9. Event terbaru (10 log terakhir) ───────────────────────
        $recentEvents = SwitchLog::with('switch.location')
            ->orderBy('checked_at', 'desc')
            ->limit(10)
            ->get();

        // ── 10. Alert switches ────────────────────────────────────────
        $alertSwitches = $switches->filter(
            fn($s) => in_array($s->display_status, ['DOWN', 'ABNORMAL', 'ANOMALY'])
        );

        return view('admin.dashboard', compact(
            'switches',
            'totalSwitch',
            'switchUp',
            'switchDown',
            'switchAnomal',
            'totalChecks',
            'failChecks',
            'avgLatency',
            'uptimeRate',
            'uptimeBar',
            'locations',
            'recentEvents',
            'alertSwitches'
        ));
    }

    /**
     * Deteksi anomaly dari collection yang sudah di-load (tanpa query DB).
     */
    private function detectAnomalyFromCollection(Collection $logs, $latestLog): array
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

    /**
     * Bangun uptime bar 24 jam menggunakan aggregasi DB per jam,
     * bukan load semua log ke RAM.
     */
    private function buildUptimeBar(Carbon $today, $switchIds): array
    {
        // Ambil count per jam langsung dari DB
        $hourlyStats = SwitchLog::whereDate('checked_at', $today)
            ->whereIn('switch_id', $switchIds)
            ->selectRaw('DATEPART(HOUR, checked_at) as hour, status, COUNT(*) as total')
->groupBy(DB::raw('DATEPART(HOUR, checked_at)'), 'status')
            ->get()
            ->groupBy('hour');

        $uptimeBar = [];
        for ($h = 0; $h < 24; $h++) {
            $chunk = $hourlyStats->get($h, collect());

            if ($chunk->isEmpty()) {
                $uptimeBar[] = 'unknown';
                continue;
            }

            $upCount    = $chunk->where('status', 'up')->sum('total');
            $totalCount = $chunk->sum('total');
            $pct        = $upCount / $totalCount * 100;

            if ($pct >= 80) {
                $uptimeBar[] = 'ok';
            } elseif ($pct >= 40) {
                $uptimeBar[] = 'warn';
            } else {
                $uptimeBar[] = 'fail';
            }
        }

        return $uptimeBar;
    }
}
