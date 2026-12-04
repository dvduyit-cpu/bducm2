<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('excess_payments')) {
            return;
        }

        Schema::create('excess_payments', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('payment_key', 120);
            $table->enum('payment_kind', ['excess_kpi', 'collaborator']);
            $table->unsignedBigInteger('personnel_id');
            $table->unsignedBigInteger('course_id')->nullable();
            $table->unsignedSmallInteger('year');
            $table->enum('period_type', ['month', 'quarter', 'year']);
            $table->unsignedTinyInteger('period_value')->default(0);
            $table->decimal('target_quantity', 12, 2)->default(0);
            $table->decimal('actual_quantity', 12, 2)->default(0);
            $table->decimal('excess_quantity', 12, 2)->default(0);
            $table->decimal('revenue_amount', 18, 2)->default(0);
            $table->decimal('payment_rate', 18, 2)->default(0);
            $table->decimal('payment_amount', 18, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'paid', 'cancelled'])->default('pending');
            $table->dateTime('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('calculated_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unique(['payment_key', 'year', 'period_type', 'period_value'], 'payment_period_unique');
            $table->index(['status', 'year'], 'payment_status_idx');
            $table->foreign('personnel_id', 'fk_excess_payments_personnel')->references('id')->on('personnels')->onDelete('restrict');
            $table->foreign('course_id', 'fk_excess_payments_course')->references('id')->on('courses')->onDelete('set null');
            $table->foreign('approved_by', 'fk_excess_payments_approved_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('paid_by', 'fk_excess_payments_paid_by')->references('id')->on('users')->onDelete('set null');
            $table->foreign('calculated_by', 'fk_excess_payments_calculated_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('excess_payments');
    }
};
