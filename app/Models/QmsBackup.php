<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QmsBackup extends Model
{
    protected $fillable = [
        'backup_reference',
        'file_name',
        'file_path',
        'backup_type',
        'file_size',
        'checksum',
        'status',
        'remarks',
        'created_by',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
