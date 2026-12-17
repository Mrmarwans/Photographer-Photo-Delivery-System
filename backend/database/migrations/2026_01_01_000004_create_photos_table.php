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
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_id')->constrained('galleries')->restrictOnDelete();
            $table->string('provider', 30);
            $table->string('original_name', 255);
            $table->string('provider_file_id', 255)->nullable();
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('preview_path', 500)->nullable();
            $table->string('thumbnail_path', 500)->nullable();
            $table->string('processing_status', 30);
            $table->timestamps();

            $table->index('gallery_id');
            $table->index('processing_status');
            $table->index('provider_file_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
