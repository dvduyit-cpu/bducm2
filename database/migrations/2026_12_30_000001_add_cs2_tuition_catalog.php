<?php

use Database\Seeders\Cs2TuitionCatalogSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new Cs2TuitionCatalogSeeder)->run();
    }

    public function down(): void
    {
        // Preserve catalog records that may be referenced by classes and registrations.
    }
};
