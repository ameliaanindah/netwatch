<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\SwitchModel;

class ViewerMonitoringController extends Controller
{
    public function index()
    {
        // Ambil semua lokasi beserta switch, log terbaru, dan semua log-nya
        $locations = Location::with([
            'switches.latestLog',
            'switches.logs',
        ])->get();

        // Cek kondisi tiap switch satu per satu
        foreach ($locations as $location) {
            foreach ($location->switches as $switch) {
                // Deteksi apakah switch stabil, mati, atau bolak-balik (flapping)
                $result                 = $switch->detectAnomaly();
                $switch->status         = strtolower($result['status']);
                $switch->save();
                $switch->display_status = strtoupper($result['status']);
                $switch->is_anomaly     = $result['anomaly'];

                // Kapan terakhir kali switch ini di-ping
                $switch->last_check = optional(
                    $switch->logs()->latest('updated_at')->first()
                )->updated_at;
            }
        }

        // Hitung ringkasan status semua switch untuk ditampilkan di hero section
        $allSwitches  = SwitchModel::all();
        $totalSwitch  = $allSwitches->count();
        $countUp      = $allSwitches->filter(fn($s) => strtolower($s->status) === 'up')->count();
        $countDown    = $allSwitches->filter(fn($s) => strtolower($s->status) === 'down')->count();
        $countAnomaly = $allSwitches->filter(fn($s) => in_array(strtolower($s->status), ['anomaly', 'abnormal']))->count();

        // Susun data lokasi + switch ke format JSON untuk dipakai JS saat halaman pertama kali dibuka
        // Tujuannya supaya JS tidak perlu fetch lagi saat load — datanya langsung tersedia
        $locationsJson = $locations->map(function ($loc) {
            return [
                'id'       => $loc->id,
                'building' => $loc->building,
                'floor'    => $loc->floor,
                'room'     => $loc->room,
                'switches' => $loc->switches->map(function ($sw) {
                    $latestLog = $sw->latestLog;
                    return [
                        'id'                => $sw->id,
                        'code'              => $sw->code,
                        'name'              => $sw->name,
                        'ip_address'        => $sw->ip_address,
                        'status'            => $sw->status,
                        'display_status'    => $sw->display_status ?? strtoupper($sw->status),
                        'threshold_latency' => $sw->threshold_latency ?? 150,
                        'last_check'        => $sw->last_check,
                        // Log terakhir — kalau tidak ada, kirim null
                        'latest_log'        => $latestLog ? [
                            'latency'    => $latestLog->latency,
                            'status'     => $latestLog->status,
                            'checked_at' => $latestLog->checked_at,
                        ] : null,
                    ];
                })->values(),
            ];
        })->values();

        return view('viewer.monitoring', compact(
            'locations',
            'locationsJson',
            'totalSwitch',
            'countUp',
            'countDown',
            'countAnomaly'
        ));
    }

    public function json()
    {
        // Ambil data terbaru — dipanggil JS setiap 30 detik untuk auto-refresh
        $locations = Location::with([
            'switches.latestLog',
            'switches.logs',
        ])->get();

        // Sama seperti index(), cek kondisi tiap switch
        foreach ($locations as $location) {
            foreach ($location->switches as $switch) {
                $result                 = $switch->detectAnomaly();
                $switch->status         = strtolower($result['status']);
                $switch->save();
                $switch->display_status = strtoupper($result['status']);
                $switch->last_check     = optional(
                    $switch->logs()->latest('updated_at')->first()
                )->updated_at;
            }
        }

        // Susun data ke format yang sama dengan locationsJson di index()
        $data = $locations->map(function ($loc) {
            return [
                'id'       => $loc->id,
                'building' => $loc->building,
                'floor'    => $loc->floor,
                'room'     => $loc->room,
                'switches' => $loc->switches->map(function ($sw) {
                    $latestLog = $sw->latestLog;
                    return [
                        'id'                => $sw->id,
                        'code'              => $sw->code,
                        'name'              => $sw->name,
                        'ip_address'        => $sw->ip_address,
                        'status'            => $sw->status,
                        'display_status'    => $sw->display_status ?? strtoupper($sw->status),
                        'threshold_latency' => $sw->threshold_latency ?? 150,
                        'last_check'        => $sw->last_check,
                        'latest_log'        => $latestLog ? [
                            'latency'    => $latestLog->latency,
                            'status'     => $latestLog->status,
                            'checked_at' => $latestLog->checked_at,
                        ] : null,
                    ];
                })->values(),
            ];
        })->values();

        // Kirim sebagai JSON ke JS
        return response()->json(['locations' => $data]);
    }

    public function switchDetail($id)
    {
        // Pakai logika yang sama dengan SwitchController@detailAjax
        // supaya tidak tulis ulang kode yang sama dua kali
        $switchController = app(\App\Http\Controllers\SwitchController::class);
        return $switchController->detailAjax($id);
    }
}
