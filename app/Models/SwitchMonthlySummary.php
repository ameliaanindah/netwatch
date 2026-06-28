<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SwitchMonthlySummary extends Model
{
    protected $table = 'switch_monthly_summary';

    protected $fillable = [
        'switch_id', 'year', 'month',
        'avg_latency', 'min_latency', 'max_latency',
        'total_pings', 'up_count', 'down_count', 'timeout_count',
        'uptime_pct', 'anomaly_days', 'total_days',
    ];

    public function switch()
    {
        return $this->belongsTo(SwitchModel::class, 'switch_id');
    }
}
