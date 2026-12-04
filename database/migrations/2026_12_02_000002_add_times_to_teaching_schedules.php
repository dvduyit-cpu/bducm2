<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('teaching_schedules', function (Blueprint $table) {
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedTinyInteger('period_minutes')->nullable();
            $table->unsignedTinyInteger('period_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teaching_schedules', fn (Blueprint $table) => $table->dropColumn(['start_time', 'end_time', 'period_minutes', 'period_count']));
    }
};
