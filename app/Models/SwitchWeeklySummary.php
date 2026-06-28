<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SwitchWeeklySummary extends Model
{
    protected $table = 'switch_weekly_summary';

    protected $fillable = [
        'switch_id', 'iso_year', 'iso_week', 'week_start', 'week_end',
        'avg_latency', 'min_latency', 'max_latency',
        'total_pings', 'up_count', 'down_count', 'timeout_count',
        'uptime_pct', 'anomaly_days',
    ];

    protected $casts = [
        'week_start' => 'date',
        'week_end'   => 'date',
    ];

    public function switch()
    {
        return $this->belongsTo(SwitchModel::class, 'switch_id');
    }
}
