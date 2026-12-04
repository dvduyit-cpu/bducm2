<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('teaching_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('teacher_user_id')->nullable()->change();
            $table->string('external_teacher_name')->nullable();
        });
    }

    public function down(): void
    {
        // Keep the teacher link nullable so external lessons are preserved.
        Schema::table('teaching_schedules', fn (Blueprint $table) => $table->dropColumn('external_teacher_name'));
    }
};
