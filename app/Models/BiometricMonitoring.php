<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricMonitoring extends Model
{
    protected $fillable = [
        'jenis',
        'upt_id',
        'kanwil_id',
        'biometric_device_id',
        'monitoring_date',
        'register_count',
        'reg_succeed_count',
        'reg_failed_count',
        'matcher_count',
        'matcher_found_count',
        'matcher_not_found_count',
        'matcher_found_double_count',
        'original_upt_name',
        'source_id',
    ];

    protected $casts = [
        'monitoring_date' => 'date',
    ];

    public function upt()
    {
        return $this->belongsTo(Upt::class);
    }

    public function kanwil()
    {
        return $this->belongsTo(Kanwil::class);
    }

    public function device()
    {
        return $this->belongsTo(BiometricDevice::class, 'biometric_device_id');
    }
}
