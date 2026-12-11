<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('studio_name', 60)->nullable();
            $table->string('brand_color', 7)->nullable();
        });

        Schema::table('photos', function (Blueprint $table) {
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['studio_name', 'brand_color']);
        });

        Schema::table('photos', function (Blueprint $table) {
            $table->dropColumn(['width', 'height']);
        });
    }
};