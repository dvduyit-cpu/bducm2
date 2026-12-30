<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Cs2TuitionCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(__DIR__.'/cs2_tuition_catalog.json'), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($catalog) {
            foreach ($catalog as $program) {
                $programId = $this->insertMissing('language_programs', $program['code'], [
                    'name' => $program['name'], 'description' => $program['description'], 'active' => true,
                ]);
                foreach ($program['courses'] as $course) {
                    $levelId = $this->insertMissing('language_levels', $course['code'], [
                        'language_program_id' => $programId, 'name' => $course['name'],
                        'default_tuition' => $course['tuition'], 'expected_hours' => 0,
                        'expected_sessions' => 0, 'description' => $course['description'],
                    ]);
                    $this->insertMissing('language_courses', $course['code'], [
                        'language_program_id' => $programId, 'language_level_id' => $levelId,
                        'name' => $course['name'], 'textbook' => $course['textbook'],
                        'tuition' => $course['tuition'], 'duration_hours' => 0, 'sessions' => 0,
                        'description' => $course['description'], 'active' => true,
                    ]);
                }
            }
        });
    }

    private function insertMissing(string $table, string $code, array $values): int
    {
        $id = DB::table($table)->where('code', $code)->value('id');

        return $id ? (int) $id : DB::table($table)->insertGetId([
            'code' => $code, ...$values, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
