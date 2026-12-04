<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations may already have this table from the SQL import.
        if (Schema::hasTable('users')) {
            return;
        }

        Schema::create('users', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->id();
            $table->unsignedBigInteger('personnel_id')->nullable();
            $table->unsignedBigInteger('role_id');
            $table->string('name', 150);
            $table->string('email', 150);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password', 255);
            $table->boolean('active')->default(1);
            $table->boolean('must_change_password')->default(0);
            $table->dateTime('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
            $table->string('remember_token', 100)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->unique(['email'], 'users_email_unique');
            $table->unique(['personnel_id'], 'users_personnel_unique');
            $table->index(['role_id'], 'users_role_idx');
            $table->index(['active', 'deleted_at'], 'users_active_idx');
            $table->foreign('personnel_id', 'fk_users_personnel')->references('id')->on('personnels')->onDelete('set null');
            $table->foreign('role_id', 'fk_users_role')->references('id')->on('roles')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
