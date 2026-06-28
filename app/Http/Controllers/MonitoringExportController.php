<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\SwitchModel;

class MonitoringExportController extends Controller
{
    public function exportCsv()
    {
        $locations = Location::with(['switches' => function ($q) {
            $q->with(['logs' => function ($q2) {
                $q2->whereDate('checked_at', today())->latest('checked_at');
            }]);
        }])->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="data_monitoring_' . now()->format('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($locations) {
            $file = fopen('php://output', 'w');

            fputcsv($file, [
                'No', 'Gedung', 'Lantai', 'Ruangan',
                'Nama Switch', 'IP Address', 'Status',
                'Latency Terakhir (ms)', 'Last Check'
            ]);

            $no = 1;
            foreach ($locations as $loc) {
                if ($loc->switches->isEmpty()) {
                    fputcsv($file, [
                        $no++,
                        $loc->building,
                        $loc->floor    ?? '-',
                        $loc->room,
                        '-', '-', '-', '-', '-',
                    ]);
                    continue;
                }

                foreach ($loc->switches as $sw) {
                    $latestLog = $sw->logs->first();
                    fputcsv($file, [
                        $no++,
                        $loc->building,
                        $loc->floor ?? '-',
                        $loc->room,
                        $sw->name,
                        $sw->ip_address,
                        strtoupper($sw->display_status ?? 'UNKNOWN'),
                        optional($latestLog)->latency ?? '-',
                        $sw->last_check
                            ? \Carbon\Carbon::parse($sw->last_check)->format('Y-m-d H:i:s')
                            : '-',
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportSql()
    {
        $locations = Location::with(['switches' => function ($q) {
            $q->with(['logs' => function ($q2) {
                $q2->whereDate('checked_at', today())->latest('checked_at');
            }]);
        }])->get();

        $lines   = [];
        $lines[] = "-- Export Data Monitoring";
        $lines[] = "-- Generated: " . now()->toDateTimeString();
        $lines[] = "-- NetWatch v1.0.0";
        $lines[] = "";
        $lines[] = "INSERT INTO monitoring_snapshot (building, floor, room, switch_name, ip_address, status, latency, last_check) VALUES";

        $rows = [];
        foreach ($locations as $loc) {
            foreach ($loc->switches as $sw) {
                $latestLog = $sw->logs->first();
                $building  = addslashes($loc->building);
                $floor     = addslashes($loc->floor    ?? '');
                $room      = addslashes($loc->room);
                $name      = addslashes($sw->name);
                $ip        = addslashes($sw->ip_address);
                $status    = strtoupper($sw->display_status ?? 'UNKNOWN');
                $latency   = optional($latestLog)->latency;
                $lastCheck = $sw->last_check
                    ? \Carbon\Carbon::parse($sw->last_check)->format('Y-m-d H:i:s')
                    : null;

                $rows[] = "('{$building}', '{$floor}', '{$room}', '{$name}', '{$ip}', '{$status}', "
                        . ($latency   !== null ? "'{$latency}'"   : "NULL") . ", "
                        . ($lastCheck !== null ? "'{$lastCheck}'" : "NULL") . ")";
            }
        }

        $lines[] = implode(",\n", $rows) . ";";

        return response(implode("\n", $lines), 200, [
            'Content-Type'        => 'text/plain',
            'Content-Disposition' => 'attachment; filename="data_monitoring_' . now()->format('Ymd_His') . '.sql"',
        ]);
    }
}
