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
        Schema::create('gallery_drive_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gallery_id')->unique()->constrained('galleries')->restrictOnDelete();
            $table->string('drive_folder_id', 255);
            $table->string('folder_name', 255);
            $table->timestamps();

            $table->index('drive_folder_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gallery_drive_folders');
    }
};
