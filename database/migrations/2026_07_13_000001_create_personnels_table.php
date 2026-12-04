<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('personnels')) {
            return;
        }

        Schema::create('personnels', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->string('code', 50)->nullable();
            $table->string('name', 150);
            $table->string('normalized_name', 180);
            $table->enum('type', ['teacher', 'employee', 'leader', 'collaborator', 'admin']);
            $table->string('position', 150)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->decimal('default_kpi', 12, 2)->default(0);
            $table->boolean('has_kpi')->default(1);
            $table->enum('payment_type', ['none', 'percentage', 'per_student', 'fixed'])->default('none');
            $table->decimal('payment_value', 18, 2)->default(0);
            $table->boolean('active')->default(1);
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['code'], 'personnels_code_unique');
            $table->index(['normalized_name'], 'personnels_normalized_idx');
            $table->index(['type', 'active'], 'personnels_type_active_idx');
            $table->index(['deleted_at'], 'personnels_deleted_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnels');
    }
};
