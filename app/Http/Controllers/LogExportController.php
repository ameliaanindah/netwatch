<?php

namespace App\Http\Controllers;

use App\Models\SwitchLog;
use Carbon\Carbon;

class LogExportController extends Controller
{
    public function exportCsv()
    {
        $logs = SwitchLog::with('switch.location')
            ->orderBy('checked_at', 'desc')
            ->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data_log_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');

            fputcsv($file, ['No', 'Switch', 'IP Address', 'Lokasi', 'Status', 'Latency (ms)', 'Checked At']);

            foreach ($logs as $i => $log) {
                fputcsv($file, [
                    $i + 1,
                    optional($log->switch)->name        ?? '-',
                    optional($log->switch)->ip_address  ?? '-',
                    optional(optional($log->switch)->location)->building ?? '-',
                    strtoupper($log->status ?? 'unknown'),
                    $log->latency ?? '-',
                    $log->checked_at ? Carbon::parse($log->checked_at)->format('Y-m-d H:i:s') : '-',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSql()
    {
        $logs = SwitchLog::with('switch')
            ->orderBy('checked_at', 'desc')
            ->get();

        $lines   = [];
        $lines[] = "-- Export Data Log";
        $lines[] = "-- Generated: " . now()->toDateTimeString();
        $lines[] = "-- NetWatch v1.0.0";
        $lines[] = "";
        $lines[] = "INSERT INTO switch_logs (switch_id, status, latency, checked_at) VALUES";

        $rows = [];
        foreach ($logs as $log) {
            $switchId  = (int) $log->switch_id;
            $status    = addslashes(strtolower($log->status ?? 'unknown'));
            $latency   = $log->latency !== null ? $log->latency : 'NULL';
            $checkedAt = $log->checked_at
                ? Carbon::parse($log->checked_at)->format('Y-m-d H:i:s')
                : null;

            $rows[] = "({$switchId}, '{$status}', "
                    . ($log->latency !== null ? "'{$latency}'" : "NULL") . ", "
                    . ($checkedAt ? "'{$checkedAt}'" : "NULL") . ")";
        }

        $lines[] = implode(",\n", $rows) . ";";

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/plain',
            'Content-Disposition' => 'attachment; filename="data_log_' . now()->format('Ymd_His') . '.sql"',
        ]);
    }
}