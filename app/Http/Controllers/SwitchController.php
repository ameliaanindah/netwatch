<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SwitchModel;
use App\Models\Location;
use App\Models\SwitchLog;
use Symfony\Component\Process\Process;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class SwitchController extends Controller
{
    public function index()
    {
        return $this->create();
    }

    public function create()
    {
        $locations = Location::select('id', 'building', 'room')
            ->orderBy('building')
            ->orderBy('room')
            ->get();

        // ── Load switch tanpa 'logs' (hemat RAM) ────────────────────
        $switches = SwitchModel::with(['location', 'latestLog'])
            ->orderBy('is_active', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get();

        $switchIds = $switches->pluck('id');

        // ── Load logs 30 menit terakhir SEKALIGUS untuk anomaly ──────
        $recentLogs = SwitchLog::whereIn('switch_id', $switchIds)
            ->where('checked_at', '>=', Carbon::now()->subMinutes(30))
            ->get()
            ->groupBy('switch_id');

        // ── Load latency terbaru per switch (1 query) ────────────────
        $latestUpLogs = SwitchLog::whereIn('switch_id', $switchIds)
            ->where('status', 'up')
            ->orderBy('checked_at', 'desc')
            ->get()
            ->unique('switch_id')
            ->keyBy('switch_id');

        // ── Load last_check per switch (1 query) ─────────────────────
        $lastChecks = SwitchLog::whereIn('switch_id', $switchIds)
            ->orderBy('checked_at', 'desc')
            ->get()
            ->unique('switch_id')
            ->keyBy('switch_id');

        // ── Proses anomaly tanpa query tambahan ──────────────────────
        $statusUpdates = [];
        foreach ($switches as $switch) {
            $logs      = $recentLogs->get($switch->id, collect());
            $latestLog = $switch->latestLog;

            $result = $this->detectAnomalyFromCollection($logs, $latestLog);

            $switch->display_status = strtoupper($result['status']);
            $switch->is_anomaly     = $result['anomaly'];
            $switch->last_check     = optional($lastChecks->get($switch->id))->checked_at;
            $switch->latest_latency = optional($latestUpLogs->get($switch->id))->latency;

            // Kumpulkan hanya yang statusnya berubah
            if ($switch->status !== strtolower($result['status'])) {
                $statusUpdates[$switch->id] = strtolower($result['status']);
            }
        }

        // ── Batch update status (1 query per status, bukan N query) ──
        foreach ($statusUpdates as $id => $status) {
            SwitchModel::where('id', $id)->update(['status' => $status]);
        }

        return view('admin.switch.create', compact('locations', 'switches'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'ip_address'  => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
        ], [
            'name.required'        => 'Nama Switch wajib diisi.',
            'ip_address.required'  => 'IP Address wajib diisi.',
            'location_id.required' => 'Lokasi wajib dipilih.',
            'location_id.exists'   => 'Lokasi yang dipilih tidak valid.',
        ]);

        SwitchModel::create([
            'code'        => Str::uuid(),
            'name'        => $request->name,
            'ip_address'  => $request->ip_address,
            'location_id' => $request->location_id,
            'status'      => 'unknown',
            'latency'     => null,
            'is_active'   => true,
        ]);

        return redirect()->route('admin.switch.create')
            ->with('success', 'Switch berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'ip_address'  => 'required|string|max:255',
            'location_id' => 'required|exists:locations,id',
        ], [
            'name.required'        => 'Nama Switch wajib diisi.',
            'ip_address.required'  => 'IP Address wajib diisi.',
            'location_id.required' => 'Lokasi wajib dipilih.',
            'location_id.exists'   => 'Lokasi yang dipilih tidak valid.',
        ]);

        $switch = SwitchModel::findOrFail($id);
        $switch->update([
            'name'        => $request->name,
            'ip_address'  => $request->ip_address,
            'location_id' => $request->location_id,
        ]);

        return response()->json(['success' => true]);
    }

    public function toggleActive(Request $request, $id)
    {
        try {
            $isActive = filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN);

            SwitchModel::where('id', $id)->update([
                'is_active'  => $isActive ? 1 : 0,
                'updated_at' => $isActive ? now() : '2000-01-01 00:00:00',
            ]);

            return response()->json([
                'success'   => true,
                'is_active' => $isActive,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function show($id)
    {
        $switch = SwitchModel::with('location')->findOrFail($id);

        $logs = SwitchLog::where('switch_id', $id)
            ->whereDate('checked_at', now()->toDateString())
            ->orderBy('checked_at', 'asc')
            ->get();

        return view('admin.switch.show', compact('switch', 'logs'));
    }

    public function ping($id)
    {
        $switch = SwitchModel::findOrFail($id);

        if (!$switch->is_active) {
            return response()->json([
                'final_status' => 'DISABLED',
                'latency'      => null,
            ]);
        }

        $ip      = $switch->ip_address;
        $process = new Process(['ping', '-n', '1', $ip]);
        $process->run();
        $output = $process->getOutput();

        if ($process->isSuccessful() && str_contains($output, 'Reply from')) {
            preg_match('/time[=<]?\s?(\d+)ms/i', $output, $matches);
            $latency = isset($matches[1]) ? (int)$matches[1] : null;
            $status  = 'up';
        } else {
            $latency = null;
            $status  = 'down';
        }

        SwitchLog::create([
            'switch_id'  => $switch->id,
            'status'     => $status,
            'latency'    => $latency,
            'checked_at' => now(),
        ]);

        // Ambil 5 log terbaru (hanya status, ringan)
        $recentStatuses = SwitchLog::where('switch_id', $switch->id)
            ->latest('checked_at')
            ->take(5)
            ->pluck('status');

        $hasUp   = $recentStatuses->contains('up');
        $hasDown = $recentStatuses->contains('down');

        if ($hasUp && $hasDown) {
            $finalStatus = 'ABNORMAL';
        } elseif ($status === 'up') {
            $finalStatus = 'UP';
        } else {
            $finalStatus = 'DOWN';
        }

        return response()->json([
            'final_status' => $finalStatus,
            'latency'      => $latency,
        ]);
    }

    public function detailAjax($id)
    {
        try {
            $switch   = SwitchModel::with(['location', 'latestLog'])->findOrFail($id);
            $location = $switch->location ?? Location::find($switch->location_id);

            // Load logs hari ini sekali, proses di PHP
            $logs = SwitchLog::where('switch_id', $id)
                ->whereDate('checked_at', Carbon::today())
                ->orderBy('checked_at', 'desc')
                ->get(['id', 'switch_id', 'status', 'latency', 'checked_at']);

            $anomalyResult = $switch->detectAnomaly();
            $currentStatus = strtolower($anomalyResult['status']);

            if (!$switch->is_active) {
                $currentStatus = 'disabled';
            }

            // Proses stats dari collection (tanpa query tambahan)
            $latencyValues = $logs->whereNotNull('latency')
                                  ->pluck('latency')
                                  ->map(fn($v) => (float) $v);

            $totalPings   = $logs->count();
            $timeoutCount = $logs->filter(
                fn($l) => is_null($l->latency) || strtolower($l->status) === 'down'
            )->count();

            $avgLatency = $latencyValues->isNotEmpty() ? round($latencyValues->avg(), 1) : null;
            $minLatency = $latencyValues->isNotEmpty() ? $latencyValues->min() : null;
            $maxLatency = $latencyValues->isNotEmpty() ? $latencyValues->max() : null;
            $packetLoss = $totalPings > 0 ? round($timeoutCount / $totalPings * 100, 1) : null;
            $upCount    = $logs->where('status', 'up')->count();
            $uptimePct  = $totalPings > 0 ? round($upCount / $totalPings * 100, 1) : null;

            $threshold     = $switch->threshold_latency ?? 150;
            $anomalyReason = null;

            if (!$switch->is_active) {
                $anomalyReason = 'Switch dinonaktifkan, monitoring tidak berjalan.';
            } elseif (in_array($currentStatus, ['anomaly', 'abnormal'])) {
                if ($packetLoss >= 50) {
                    $anomalyReason = "Packet loss tinggi ({$packetLoss}%)";
                } elseif ($avgLatency && $avgLatency > $threshold) {
                    $anomalyReason = "Latency melebihi threshold ({$avgLatency} ms > {$threshold} ms)";
                } elseif ($timeoutCount > 3) {
                    $anomalyReason = "Banyak timeout ({$timeoutCount}x dari {$totalPings} ping)";
                } else {
                    $anomalyReason = $anomalyResult['reason'] ?? 'Terdeteksi anomaly oleh sistem';
                }
            } elseif ($currentStatus === 'down') {
                $anomalyReason = $totalPings > 0
                    ? "Switch tidak merespons ({$totalPings} ping gagal)"
                    : 'Switch tidak merespons';
            }

            $incidents = $this->buildIncidents($logs);

            return response()->json([
                'switch' => [
                    'id'                => $switch->id,
                    'code'              => $switch->code,
                    'name'              => $switch->name,
                    'ip_address'        => $switch->ip_address,
                    'location'          => $location,
                    'status'            => strtoupper($currentStatus),
                    'last_check'        => optional($switch->latestLog)->checked_at,
                    'anomaly'           => $anomalyResult['anomaly'],
                    'uptime_pct'        => $uptimePct,
                    'threshold_latency' => $threshold,
                    'is_active'         => $switch->is_active,
                ],
                'logs'          => $logs->map(fn($log) => [
                    'id'         => $log->id,
                    'switch_id'  => $log->switch_id,
                    'status'     => $log->status,
                    'latency'    => $log->latency,
                    'checked_at' => $log->checked_at,
                ])->values(),
                'stats'         => [
                    'total'         => $totalPings,
                    'up_count'      => $upCount,
                    'timeout_count' => $timeoutCount,
                    'avg_latency'   => $avgLatency,
                    'min_latency'   => $minLatency,
                    'max_latency'   => $maxLatency,
                    'packet_loss'   => $packetLoss,
                ],
                'threshold'      => $threshold,
                'anomaly_reason' => $anomalyReason,
                'incidents'      => $incidents,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy($id)
    {
        SwitchModel::findOrFail($id)->delete();
        return back()->with('success', 'Switch berhasil dihapus');
    }

    // ── Export CSV ────────────────────────────────────────────────────
    public function exportCsv()
    {
        $switches = SwitchModel::with('location')->get();

        // Load latency terbaru semua switch sekaligus (1 query, bukan N)
        $latestUpLogs = SwitchLog::whereIn('switch_id', $switches->pluck('id'))
            ->where('status', 'up')
            ->orderBy('checked_at', 'desc')
            ->get()
            ->unique('switch_id')
            ->keyBy('switch_id');

        $lastChecks = SwitchLog::whereIn('switch_id', $switches->pluck('id'))
            ->orderBy('checked_at', 'desc')
            ->get()
            ->unique('switch_id')
            ->keyBy('switch_id');

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data_switch_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($switches, $latestUpLogs, $lastChecks) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['No', 'Nama Switch', 'IP Address', 'Lokasi', 'Lantai', 'Ruangan', 'Status', 'Aktif', 'Latency (ms)', 'Last Check']);

            foreach ($switches as $i => $sw) {
                $lastCheck  = optional($lastChecks->get($sw->id))->checked_at;
                $latency    = optional($latestUpLogs->get($sw->id))->latency ?? '-';

                fputcsv($file, [
                    $i + 1,
                    $sw->name,
                    $sw->ip_address,
                    optional($sw->location)->building ?? '-',
                    optional($sw->location)->floor    ?? '-',
                    optional($sw->location)->room     ?? '-',
                    strtoupper($sw->display_status    ?? 'unknown'),
                    $sw->is_active ? 'Ya' : 'Tidak',
                    $latency,
                    $lastCheck ? Carbon::parse($lastCheck)->format('Y-m-d H:i:s') : '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── Export SQL ────────────────────────────────────────────────────
    public function exportSql()
    {
        $switches = SwitchModel::with('location')->get();

        $lastChecks = SwitchLog::whereIn('switch_id', $switches->pluck('id'))
            ->orderBy('checked_at', 'desc')
            ->get()
            ->unique('switch_id')
            ->keyBy('switch_id');

        $lines   = [];
        $lines[] = "-- Export Data Switch";
        $lines[] = "-- Generated: " . now()->toDateTimeString();
        $lines[] = "-- NetWatch v1.0.0";
        $lines[] = "";
        $lines[] = "INSERT INTO switches (name, ip_address, building, floor, room, status, is_active, last_check) VALUES";

        $rows = [];
        foreach ($switches as $sw) {
            $name      = addslashes($sw->name);
            $ip        = addslashes($sw->ip_address);
            $building  = addslashes(optional($sw->location)->building ?? '');
            $floor     = addslashes(optional($sw->location)->floor    ?? '');
            $room      = addslashes(optional($sw->location)->room     ?? '');
            $status    = strtoupper($sw->display_status ?? 'UNKNOWN');
            $isActive  = $sw->is_active ? 1 : 0;
            $lastCheck = optional($lastChecks->get($sw->id))->checked_at;
            $lastCheck = $lastCheck ? Carbon::parse($lastCheck)->format('Y-m-d H:i:s') : null;

            $rows[] = "('{$name}', '{$ip}', '{$building}', '{$floor}', '{$room}', '{$status}', {$isActive}, "
                    . ($lastCheck ? "'{$lastCheck}'" : "NULL") . ")";
        }

        $lines[] = implode(",\n", $rows) . ";";

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/plain',
            'Content-Disposition' => 'attachment; filename="data_switch_' . now()->format('Ymd_His') . '.sql"',
        ]);
    }

    /* ================================================================
       HELPERS
       ================================================================ */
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

    private function buildIncidents($logs): array
    {
        $chronoLogs = $logs->sortBy('checked_at')->values();
        $incidents  = [];
        $inDown     = false;
        $downStart  = null;

        foreach ($chronoLogs as $log) {
            $status = strtolower($log->status ?? '');

            if (!$inDown && $status === 'down') {
                $inDown    = true;
                $downStart = $log->checked_at;
            } elseif ($inDown && $status === 'up') {
                $incidents[] = [
                    'start'    => $downStart,
                    'end'      => $log->checked_at,
                    'duration' => $downStart
                        ? Carbon::parse($downStart)->diffInSeconds(Carbon::parse($log->checked_at))
                        : null,
                    'resolved' => true,
                ];
                $inDown    = false;
                $downStart = null;
            }
        }

        if ($inDown && $downStart) {
            $incidents[] = [
                'start'    => $downStart,
                'end'      => null,
                'duration' => Carbon::parse($downStart)->diffInSeconds(now()),
                'resolved' => false,
            ];
        }

        return $incidents;
    }
}
