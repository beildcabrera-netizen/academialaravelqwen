<?php

namespace App\Shared\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupLog extends Model
{
    use HasFactory;

    protected $table = 'backup_log';

    protected $fillable = [
        'action',
        'file_name',
        'file_size',
        'notes',
        'status',
        'error_message',
        'registered_by',
    ];

    protected $casts = [
        'file_size' => 'integer',
    ];

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }
}
