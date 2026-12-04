<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('courses')) {
            return;
        }

        Schema::create('courses', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('code', 50)->nullable();
            $table->string('name', 200);
            $table->string('normalized_name', 220);
            $table->string('category', 150)->nullable();
            $table->decimal('conversion_quantity', 10, 2)->default(1);
            $table->decimal('conversion_kpi', 10, 2)->default(1);
            $table->enum('conversion_mode', ['proportional', 'full_group'])->default('proportional');
            $table->decimal('default_excess_rate', 18, 2)->default(0);
            $table->boolean('active')->default(1);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['code'], 'courses_code_unique');
            $table->unique(['normalized_name'], 'courses_normalized_unique');
            $table->index(['active', 'deleted_at'], 'courses_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
