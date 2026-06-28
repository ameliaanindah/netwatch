<?php

namespace App\Models;

    use Illuminate\Database\Eloquent\Model;
    use App\Models\Location;
    use App\Models\SwitchLog;
    use Illuminate\Support\Str;
    use Carbon\Carbon;

    class SwitchModel extends Model
    {
        protected $table = 'switches';

        protected $fillable = [
            'code',
            'name',
            'ip_address',
            'location_id',
            'status',
            'latency',
            'is_active',
        ];

        protected $casts = [
        'is_active' => 'boolean',
        ];


            protected static function boot()
        {
            parent::boot();

            static::creating(function ($model) {
                if (empty($model->code)) {
                    $model->code = Str::uuid();
                }
            });
        }

        public function location()
    {
        // Tambahkan foreign key dan owner key secara eksplisit
        return $this->belongsTo(Location::class, 'location_id', 'id');
    }

        public function logs()
        {
            return $this->hasMany(SwitchLog::class, 'switch_id', 'id');
        }

        public function latestLog()
        {
            return $this->hasOne(SwitchLog::class, 'switch_id')
                        ->orderBy('checked_at', 'desc');
        }

        /**
         * Deteksi status & anomali (flapping) 30 menit terakhir.
         * Return: ['anomaly' => bool, 'status' => 'up'|'down'|'abnormal'|'unknown']
         */
        public function detectAnomaly(): array
        {
            $latestLog = $this->latestLog;

            if (!$latestLog) {
                return ['anomaly' => false, 'status' => 'unknown'];
            }

            $logsLast30Min = $this->logs()
                ->where('checked_at', '>=', Carbon::now()->subMinutes(30))
                ->pluck('status');

            if ($logsLast30Min->count() <= 1) {
                return ['anomaly' => false, 'status' => $latestLog->status];
            }

            $hasUp   = $logsLast30Min->contains('up');
            $hasDown = $logsLast30Min->contains('down');

            // Flapping: bolak-balik UP dan DOWN dalam 30 menit
            if ($hasUp && $hasDown) {
                return ['anomaly' => true, 'status' => 'abnormal'];
            }

            return ['anomaly' => false, 'status' => $latestLog->status];
        }
    }
