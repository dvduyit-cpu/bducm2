<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('teaching_schedules', function (Blueprint $table) {
            $table->unsignedBigInteger('language_class_id')->nullable()->change();
            $table->string('class_name')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('teaching_schedules', fn (Blueprint $table) => $table->dropColumn('class_name'));
    }
};
