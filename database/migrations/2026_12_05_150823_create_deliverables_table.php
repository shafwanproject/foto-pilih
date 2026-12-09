<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('drive_file_id');
            $table->string('file_name');
            $table->timestamps();

            $table->unique(['project_id', 'drive_file_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deliverables');
    }
};