<?php

namespace Database\Seeders;

use App\Models\TeachingSchedule;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TeachingScheduleDemoSeeder extends Seeder
{
    public function run(): void
    {
        $start = Carbon::parse('2026-11-30');
        $topics = ['Greetings', 'Daily routines', 'Family and friends', 'Food and drinks', 'Travel', 'Speaking practice', 'Weekly review'];

        DB::transaction(function () use ($start, $topics): void {
            for ($day = 0; $day < 7; $day++) {
                foreach (['morning', 'evening'] as $session) {
                    $morning = $session === 'morning';
                    TeachingSchedule::firstOrCreate([
                        'teaching_date' => $start->copy()->addDays($day)->toDateString(),
                        'session' => $session,
                        'notes' => 'DEMO-WEEK-2026-11-30: Lịch mẫu để kiểm tra thứ tự ngày và gộp ô DATE.',
                    ], [
                        'start_period' => 1, 'end_period' => 2,
                        'start_time' => $morning ? '08:00' : '18:00',
                        'end_time' => $morning ? '09:30' : '19:30',
                        'period_minutes' => 45, 'period_count' => 2,
                        'language_class_id' => null,
                        'class_name' => $morning ? 'DEMO - English A1' : 'DEMO - English A2',
                        'teacher_user_id' => null,
                        'external_teacher_name' => $morning ? 'DEMO - Nguyễn Minh Anh' : 'DEMO - Trần Hoàng Nam',
                        'content' => $topics[$day].($morning ? ' - Vocabulary' : ' - Conversation'),
                        'room' => $morning ? 'DEMO-01' : 'DEMO-02',
                    ]);
                }
            }
        });

        $this->command?->info('Đã chuẩn bị 14 buổi DEMO cho tuần 30/11–06/12/2026.');
    }
}
