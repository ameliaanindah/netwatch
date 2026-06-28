<?php
// ============================================================
//  app/Models/SwitchDailySummary.php
// ============================================================
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SwitchDailySummary extends Model
{
    protected $table = 'switch_daily_summary';

    protected $fillable = [
        'switch_id', 'summary_date',
        'avg_latency', 'min_latency', 'max_latency',
        'total_pings', 'up_count', 'down_count', 'timeout_count',
        'uptime_pct', 'has_anomaly',
    ];

    protected $casts = [
        'summary_date' => 'date',
        'has_anomaly'  => 'boolean',
    ];

    public function switch()
    {
        return $this->belongsTo(SwitchModel::class, 'switch_id');
    }
}
