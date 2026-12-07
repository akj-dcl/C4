<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricDevice extends Model
{
    protected $fillable = [
        'jenis',
        'upt_id',
        'mac_address',
        'ip_address',
        'computer_name',
        'is_active',
        'last_report_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_report_date' => 'date',
    ];

    public function upt()
    {
        return $this->belongsTo(Upt::class);
    }

    public function monitorings()
    {
        return $this->hasMany(BiometricMonitoring::class);
    }
}
