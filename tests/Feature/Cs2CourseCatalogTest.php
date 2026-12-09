<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Cs2CourseCatalogTest extends TestCase
{
    public function test_catalog_keeps_training_types_distinct_and_preserves_existing_data_on_retry(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('language_programs', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('language_courses', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('language_program_id')->constrained();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('tuition')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_09_000001_add_cs2_proposed_course_catalog.php');
        $this->seed(\Database\Seeders\Cs2CourseCatalogSeeder::class);

        $this->assertSame(7, DB::table('language_programs')->count());
        $this->assertSame(23, DB::table('language_courses')->count());
        $this->assertSame(3, DB::table('language_courses')->where('name', 'like', '%Luật%')->distinct()->count('language_program_id'));
        $this->assertStringContainsString('Chưa xác định lớp ngắn hạn cụ thể', DB::table('language_courses')->where('code', 'CS2-NH-01')->value('description'));

        DB::table('language_courses')->where('code', 'CS2-VB2-01')->update(['tuition' => 123456, 'active' => false]);
        $this->seed(\Database\Seeders\Cs2CourseCatalogSeeder::class);
        $migration->up();
        $this->assertSame(23, DB::table('language_courses')->count());
        $this->assertEquals(123456, DB::table('language_courses')->where('code', 'CS2-VB2-01')->value('tuition'));
        $this->assertFalse((bool) DB::table('language_courses')->where('code', 'CS2-VB2-01')->value('active'));
    }
}
