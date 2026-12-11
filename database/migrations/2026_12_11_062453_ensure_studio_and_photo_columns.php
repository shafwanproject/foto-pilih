<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'studio_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('studio_name', 60)->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'brand_color')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('brand_color', 7)->nullable();
            });
        }

        if (! Schema::hasColumn('photos', 'width')) {
            Schema::table('photos', function (Blueprint $table) {
                $table->unsignedInteger('width')->nullable();
            });
        }

        if (! Schema::hasColumn('photos', 'height')) {
            Schema::table('photos', function (Blueprint $table) {
                $table->unsignedInteger('height')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Sengaja dikosongkan: migration ini hanya memastikan kolomnya ada.
    }
};