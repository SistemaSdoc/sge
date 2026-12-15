<?php

namespace App\Models\Central;

use Database\Factories\Central\DeveloperErrorEventFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeveloperErrorEvent extends Model
{
    /** @use HasFactory<DeveloperErrorEventFactory> */
    use HasFactory, HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'severity',
        'exception_class',
        'message',
        'status_code',
        'tenant_id',
        'tenant_name',
        'route_name',
        'method',
        'source_file',
        'source_line',
        'environment',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'source_line' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function getConnectionName(): ?string
    {
        return (string) config('tenancy.database.central_connection', config('database.default'));
    }
}
