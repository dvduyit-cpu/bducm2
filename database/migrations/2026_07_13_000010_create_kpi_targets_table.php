<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('kpi_targets')) {
            return;
        }

        Schema::create('kpi_targets', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('personnel_id');
            $table->unsignedBigInteger('course_id')->nullable();
            $table->enum('period_type', ['month', 'quarter', 'year']);
            $table->unsignedTinyInteger('quarter')->default(0);
            $table->unsignedTinyInteger('month')->default(0);
            $table->decimal('target_quantity', 12, 2)->default(0);
            $table->decimal('target_revenue', 18, 2)->default(0);
            $table->boolean('is_mandatory')->default(1);
            $table->decimal('excess_payment_per_kpi', 18, 2)->default(0);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['plan_id', 'personnel_id', 'course_id', 'period_type', 'quarter', 'month', 'deleted_at'], 'kpi_target_period_unique');
            $table->index(['plan_id', 'period_type', 'quarter', 'month'], 'kpi_target_period_idx');
            $table->index(['personnel_id'], 'kpi_target_person_idx');
            $table->foreign('plan_id', 'fk_kpi_targets_plan')->references('id')->on('kpi_plans')->onDelete('cascade');
            $table->foreign('personnel_id', 'fk_kpi_targets_personnel')->references('id')->on('personnels')->onDelete('cascade');
            $table->foreign('course_id', 'fk_kpi_targets_course')->references('id')->on('courses')->onDelete('set null');
            $table->foreign('created_by', 'fk_kpi_targets_creator')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_targets');
    }
};
