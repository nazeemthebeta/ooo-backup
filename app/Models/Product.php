<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Product extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'source_type',
        'api_token',
        'is_active',
    ];

    protected $hidden = ['api_token'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = Str::slug($product->name);
            }
            if (empty($product->api_token)) {
                $product->api_token = Str::random(64);
            }
        });

        static::created(function (Product $product) {
            $product->configuration()->create();
        });
    }

    public function configuration(): HasOne
    {
        return $this->hasOne(BackupConfiguration::class);
    }

    public function backups(): HasMany
    {
        return $this->hasMany(Backup::class);
    }

    public function storedBackups(): HasMany
    {
        return $this->backups()->where('status', 'stored')->orderBy('created_at', 'desc');
    }

    public function totalStorageBytes(): int
    {
        return (int) $this->backups()->where('status', 'stored')->sum('size_bytes');
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('api_token', $token)->where('is_active', true)->first();
    }
}
