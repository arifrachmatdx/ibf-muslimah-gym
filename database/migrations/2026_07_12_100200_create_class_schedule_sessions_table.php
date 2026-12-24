<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_schedule_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_schedule_id')->constrained()->cascadeOnDelete();
            $table->date('session_date');
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon … 7=Sun (ISO)
            $table->time('start_time');
            $table->time('end_time');
            $table->string('class_name');
            $table->foreignId('trainer_id')->nullable()->constrained('trainers')->nullOnDelete();
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['class_schedule_id', 'session_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_schedule_sessions');
    }
};
