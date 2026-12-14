<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasEncryptedId;

    public $table = 'audit_logs';

    protected $fillable = [
        'user_id',
        'action',
        'color',
        'entity_type',
        'entity_id',
        'method',
        'route',
        'status_code',
        'message',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
