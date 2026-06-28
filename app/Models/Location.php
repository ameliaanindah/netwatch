<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    // Nama tabel (opsional, tapi jelas)
    protected $table = 'locations';

    // Kolom yang boleh diisi mass assignment
    protected $fillable = [
        'building',
        'floor',
        'room',
        'description',
    ];

    /**
     * Relasi:
     * 1 Location memiliki banyak Switch
     */
    public function switches()
    {
        return $this->hasMany(SwitchModel::class, 'location_id');
    }
}
