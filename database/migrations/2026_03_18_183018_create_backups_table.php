<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('filename'); // stored filename on disk
            $table->string('original_filename'); // filename sent by the client
            $table->string('disk')->default('r2'); // storage disk name
            $table->string('path'); // full path within the disk
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('checksum')->nullable(); // sha256 of the stored file
            $table->string('status')->default('stored'); // uploading, stored, failed, deleted
            $table->json('metadata')->nullable(); // arbitrary client-supplied info
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
