<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('kpi_records')) {
            return;
        }

        Schema::create('kpi_records', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('import_batch_id')->nullable();
            $table->unsignedInteger('source_row_no')->nullable();
            $table->unsignedBigInteger('personnel_id');
            $table->unsignedBigInteger('collaborator_id')->nullable();
            $table->unsignedBigInteger('course_id');
            $table->string('student_name', 200);
            $table->string('class_name', 200)->nullable();
            $table->decimal('raw_quantity', 12, 2)->default(1);
            $table->decimal('revenue', 18, 2)->default(0);
            $table->string('receipt_no', 100)->nullable();
            $table->date('record_date');
            $table->unsignedSmallInteger('record_year');
            $table->unsignedTinyInteger('record_quarter');
            $table->unsignedTinyInteger('record_month');
            $table->decimal('conversion_quantity', 10, 2)->default(1);
            $table->decimal('conversion_kpi', 10, 2)->default(1);
            $table->enum('conversion_mode', ['proportional', 'full_group'])->default('proportional');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->index(['record_year', 'record_quarter', 'record_month'], 'kpi_records_period_idx');
            $table->index(['personnel_id', 'record_year', 'record_month'], 'kpi_records_person_period_idx');
            $table->index(['collaborator_id', 'record_year', 'record_month'], 'kpi_records_collab_period_idx');
            $table->index(['course_id'], 'kpi_records_course_idx');
            $table->foreign('import_batch_id', 'fk_kpi_records_batch')->references('id')->on('import_batches')->onDelete('set null');
            $table->foreign('personnel_id', 'fk_kpi_records_personnel')->references('id')->on('personnels')->onDelete('restrict');
            $table->foreign('collaborator_id', 'fk_kpi_records_collaborator')->references('id')->on('personnels')->onDelete('set null');
            $table->foreign('course_id', 'fk_kpi_records_course')->references('id')->on('courses')->onDelete('restrict');
            $table->foreign('created_by', 'fk_kpi_records_creator')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_records');
    }
};
