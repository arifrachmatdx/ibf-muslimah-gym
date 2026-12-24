<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // gym | workout
            $table->string('package_slug');
            $table->string('package_name');
            $table->date('week_start_date');
            $table->date('week_end_date');
            $table->string('title')->nullable();
            $table->unsignedSmallInteger('default_capacity')->default(10);
            $table->boolean('is_published')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['type', 'package_slug', 'week_start_date']);
            $table->index(['is_published', 'week_start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_schedules');
    }
};
