<?php

namespace App\Filament\Widgets;

use App\Models\Backup;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BackupStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $totalProducts  = Product::count();
        $activeProducts = Product::where('is_active', true)->count();
        $totalBackups   = Backup::where('status', 'stored')->count();
        $totalBytes     = Backup::where('status', 'stored')->sum('size_bytes');
        $recentBackups  = Backup::where('status', 'stored')
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return [
            Stat::make('Total Products', $totalProducts)
                ->description("{$activeProducts} active")
                ->color('primary'),

            Stat::make('Stored Backups', $totalBackups)
                ->description("{$recentBackups} in last 24 hours")
                ->color('success'),

            Stat::make('Total Storage Used', $this->formatBytes($totalBytes))
                ->color('warning'),
        ];
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}
