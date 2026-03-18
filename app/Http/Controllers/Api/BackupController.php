<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\EnforceRetentionPolicyJob;
use App\Models\Backup;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BackupController extends Controller
{
    /**
     * POST /api/backups/upload
     * Upload a backup file for the authenticated product.
     */
    public function upload(Request $request): JsonResponse
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');
        $config  = $product->configuration;

        if (! $config || ! $config->enabled) {
            return response()->json(['error' => 'Backups are disabled for this product.'], 403);
        }

        $maxMb = $config->max_upload_size_mb;
        $request->validate([
            'file'     => "required|file|max:" . ($maxMb * 1024),
            'metadata' => 'nullable|array',
            'notes'    => 'nullable|string|max:1000',
        ]);

        $uploadedFile    = $request->file('file');
        $originalName    = $uploadedFile->getClientOriginalName();
        $storedFilename  = Str::uuid() . '_' . $originalName;
        $storagePath     = "backups/{$product->slug}/{$storedFilename}";

        // If compress_uploads is enabled and file isn't already compressed, wrap in gzip
        if ($config->compress_uploads && ! $this->isCompressed($uploadedFile->getClientOriginalExtension())) {
            $compressedPath = $this->compressFile($uploadedFile->getRealPath(), $storedFilename);
            $storagePath    = "backups/{$product->slug}/{$storedFilename}.gz";
            $storedFilename .= '.gz';

            Storage::disk('r2')->put($storagePath, file_get_contents($compressedPath));
            $sizeBytes = Storage::disk('r2')->size($storagePath);
            $checksum  = hash_file('sha256', $compressedPath);
            @unlink($compressedPath);
        } else {
            Storage::disk('r2')->put($storagePath, file_get_contents($uploadedFile->getRealPath()));
            $sizeBytes = Storage::disk('r2')->size($storagePath);
            $checksum  = hash_file('sha256', $uploadedFile->getRealPath());
        }

        $backup = Backup::create([
            'product_id'        => $product->id,
            'filename'          => $storedFilename,
            'original_filename' => $originalName,
            'disk'              => 'r2',
            'path'              => $storagePath,
            'size_bytes'        => $sizeBytes,
            'checksum'          => $checksum,
            'status'            => 'stored',
            'metadata'          => $request->input('metadata'),
            'notes'             => $request->input('notes'),
        ]);

        // Enforce retention policy asynchronously
        EnforceRetentionPolicyJob::dispatch($product->id);

        return response()->json([
            'message'  => 'Backup uploaded successfully.',
            'backup'   => [
                'id'                => $backup->id,
                'filename'          => $backup->filename,
                'original_filename' => $backup->original_filename,
                'size'              => $backup->formatted_size,
                'checksum'          => $backup->checksum,
                'created_at'        => $backup->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * GET /api/backups
     * List backups for the authenticated product.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');

        $backups = $product->storedBackups()
            ->paginate(20)
            ->through(fn (Backup $b) => [
                'id'                => $b->id,
                'original_filename' => $b->original_filename,
                'size'              => $b->formatted_size,
                'checksum'          => $b->checksum,
                'created_at'        => $b->created_at->toIso8601String(),
            ]);

        return response()->json($backups);
    }

    /**
     * GET /api/backups/{id}/download
     * Get a temporary signed download URL.
     */
    public function download(Request $request, int $id): JsonResponse
    {
        /** @var Product $product */
        $product = $request->attributes->get('product');

        $backup = $product->backups()->where('id', $id)->where('status', 'stored')->firstOrFail();

        return response()->json([
            'url'        => $backup->getDownloadUrl(),
            'expires_in' => '30 minutes',
        ]);
    }

    private function isCompressed(string $extension): bool
    {
        return in_array(strtolower($extension), ['gz', 'zip', 'bz2', 'xz', 'zst', 'tar']);
    }

    private function compressFile(string $sourcePath, string $basename): string
    {
        $dest = sys_get_temp_dir() . '/' . $basename . '.gz';
        $in   = fopen($sourcePath, 'rb');
        $out  = gzopen($dest, 'wb9');

        while (! feof($in)) {
            gzwrite($out, fread($in, 524288));
        }

        fclose($in);
        gzclose($out);

        return $dest;
    }
}
