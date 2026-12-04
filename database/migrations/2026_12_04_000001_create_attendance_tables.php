<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            foreach (['in_open', 'in_close', 'out_open', 'out_close'] as $column) $table->time($column);
            $table->decimal('day_credit', 4, 2)->default(0.5);
            $table->timestamps();
        });
        Schema::create('attendance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('shift_id'); // Snapshot survives changes to shift templates.
            $table->date('work_date');
            $table->string('name', 100);
            foreach (['in_open', 'in_close', 'out_open', 'out_close'] as $column) $table->time($column);
            $table->decimal('day_credit', 4, 2);
            $table->timestamps();
            $table->unique(['user_id', 'work_date', 'shift_id'], 'attendance_user_date_shift_unique');
            $table->index('work_date');
        });
        Schema::create('attendance_punches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('attendance_schedules')->restrictOnDelete();
            $table->string('kind', 3);
            $table->dateTime('punched_at');
            $table->string('ip_address', 45);
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('accuracy', 12, 2);
            $table->string('user_agent', 500)->nullable();
            $table->unique(['schedule_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_punches');
        Schema::dropIfExists('attendance_schedules');
        Schema::dropIfExists('attendance_shifts');
    }
};
