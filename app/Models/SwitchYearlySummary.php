<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SwitchYearlySummary extends Model
{
    protected $table = 'switch_yearly_summary';

    protected $fillable = [
        'switch_id', 'year',
        'avg_latency', 'min_latency', 'max_latency',
        'total_pings', 'up_count', 'down_count', 'timeout_count',
        'uptime_pct', 'anomaly_months', 'total_months',
    ];

    public function switch()
    {
        return $this->belongsTo(SwitchModel::class, 'switch_id');
    }
}cd ..
cd..
