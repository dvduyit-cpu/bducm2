<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('kpi_plans')) {
            return;
        }

        Schema::create('kpi_plans', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('name', 200);
            $table->enum('status', ['draft', 'active', 'closed'])->default('draft');
            $table->enum('settlement_scope', ['month', 'quarter', 'year'])->default('quarter');
            $table->text('note')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['year'], 'kpi_plans_year_unique');
            $table->foreign('created_by', 'fk_kpi_plans_creator')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_plans');
    }
};
