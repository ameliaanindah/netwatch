<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SwitchModel;

class SwitchLog extends Model
{
    protected $table = 'switch_logs';

    protected $fillable = [
        'switch_id',
        'status',
        'latency',
        'checked_at'
    ];
    public function switch()
{
    return $this->belongsTo(SwitchModel::class, 'switch_id');
}

protected $casts = [
    'checked_at' => 'datetime',
];
}
