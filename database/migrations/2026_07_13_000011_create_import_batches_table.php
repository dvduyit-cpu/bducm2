<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('import_batches')) {
            return;
        }

        Schema::create('import_batches', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->enum('import_type', ['target', 'result'])->default('result');
            $table->enum('period_type', ['month', 'quarter', 'year']);
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('quarter')->default(0);
            $table->unsignedTinyInteger('month')->default(0);
            $table->string('original_name', 255);
            $table->string('stored_path', 500);
            $table->char('file_hash', 64);
            $table->enum('status', ['processing', 'completed', 'failed'])->default('processing');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('success_rows')->default(0);
            $table->unsignedInteger('error_rows')->default(0);
            $table->decimal('total_revenue', 18, 2)->default(0);
            $table->json('error_details')->nullable();
            $table->unsignedBigInteger('imported_by')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->index(['file_hash'], 'import_hash_idx');
            $table->index(['year', 'period_type', 'quarter', 'month'], 'import_period_idx');
            $table->foreign('imported_by', 'fk_import_batches_user')->references('id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batches');
    }
};
