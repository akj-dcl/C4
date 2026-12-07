<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiometricSyncLog extends Model
{
    protected $fillable = [
        'jenis',
        'sync_type',
        'start_date',
        'end_date',
        'records_fetched',
        'records_upserted',
        'devices_upserted',
        'status',
        'error_message',
        'duration_seconds',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'records_fetched' => 'integer',
        'records_upserted' => 'integer',
        'devices_upserted' => 'integer',
        'duration_seconds' => 'float',
    ];
}
