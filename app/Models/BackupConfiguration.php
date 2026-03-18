<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupConfiguration extends Model
{
    protected $fillable = [
        'product_id',
        'retention_count',
        'max_upload_size_mb',
        'compress_uploads',
        'enabled',
    ];

    protected $casts = [
        'retention_count'    => 'integer',
        'max_upload_size_mb' => 'integer',
        'compress_uploads'   => 'boolean',
        'enabled'            => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
