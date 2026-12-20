<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Machine extends Model
{
    protected $fillable = [
        'code',
        'name',
        'target_per_minute',
        'status',
        'current_temperature',
    ];

    protected function casts(): array
    {
        return [
            'target_per_minute' => 'integer',
            'current_temperature' => 'float',
        ];
    }

    public function telemetryLogs(): HasMany
    {
        return $this->hasMany(TelemetryLog::class);
    }

    public function downtimeLogs(): HasMany
    {
        return $this->hasMany(DowntimeLog::class);
    }
}
