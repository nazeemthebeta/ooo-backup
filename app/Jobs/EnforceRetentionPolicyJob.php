<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class EnforceRetentionPolicyJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $productId)
    {
    }

    public function handle(): void
    {
        $product = Product::with('configuration')->find($this->productId);

        if (! $product || ! $product->configuration) {
            return;
        }

        $config = $product->configuration;

        if (! $config->enabled) {
            return;
        }

        $retentionCount = $config->retention_count;

        // Get backups ordered newest-first; skip the ones we want to keep
        $toDelete = $product->storedBackups()
            ->skip($retentionCount)
            ->take(PHP_INT_MAX)
            ->get();

        foreach ($toDelete as $backup) {
            try {
                $backup->deleteFromStorage();
                Log::info("Retention: deleted backup #{$backup->id} ({$backup->original_filename}) for product {$product->name}");
            } catch (\Throwable $e) {
                Log::error("Retention: failed to delete backup #{$backup->id}: {$e->getMessage()}");
            }
        }
    }
}
