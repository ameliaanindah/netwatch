<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SwitchModel;
use App\Models\SwitchLog;
use Symfony\Component\Process\Process;

class PingSwitches extends Command
{
    protected $signature = 'ping:switches';
    protected $description = 'Ping semua switch dan simpan ke database';

    public function handle()
    {
        $switches = SwitchModel::all();

        if ($switches->isEmpty()) {
            $this->info('Tidak ada switch');
            return;
        }

        foreach ($switches as $switch) {

            $ip = $switch->ip_address;

            // Windows ping
            $process = new Process(['ping', '-n', '1', $ip]);
            $process->run();

            $output = $process->getOutput();

            if ($process->isSuccessful() && str_contains($output, 'Reply from')) {

                preg_match('/time[=<]?\s?(\d+)ms/i', $output, $matches);
                $latency = $matches[1] ?? null;

                $status = 'up';
            } else {
                $status = 'down';
                $latency = null;
            }

            // 🔹 SIMPAN KE LOG
            SwitchLog::create([
                'switch_id' => $switch->id,
                'status' => $status,
                'latency' => $latency,
                'checked_at' => now()
            ]);

            // 🔹 UPDATE STATUS TERAKHIR
            $switch->update([
                'status' => $status,
                'latency' => $latency
            ]);

            $this->info("{$switch->name} ({$ip}) => {$status}");
        }
    }
}
