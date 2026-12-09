<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $groups = [
            'TS-BDU' => ['Thạc sĩ BDU', ['Quản lý kinh tế', 'Quản trị kinh doanh', 'Tài chính ngân hàng', 'Ngôn ngữ Anh']],
            'TS-PH' => ['Thạc sĩ (Phối hợp tuyển sinh)', ['ĐH Huế', 'ĐH Trà Vinh']],
            'VB2' => ['Văn bằng 2', ['Công nghệ thông tin', 'Ngôn ngữ Anh', 'Kế toán', 'Quản trị kinh doanh', 'Dược học', 'Luật', 'Quản lý Nhà nước', 'Ngôn ngữ Trung Quốc']],
            'LT' => ['Liên thông', ['Dược học', 'Kế toán', 'Công nghệ thông tin', 'Luật', 'Giáo dục mầm non']],
            'DHTX' => ['Đại học (từ xa)', ['Luật', 'Quản lý Nhà nước']],
            'CD' => ['Cao đẳng', ['Giáo dục mầm non']],
            'NH' => ['Các lớp ngắn hạn', ['Các lớp ngắn hạn']],
        ];

        DB::transaction(function () use ($groups) {
            foreach ($groups as $key => [$group, $courses]) {
                $programCode = 'CS2-'.$key;
                $programId = DB::table('language_programs')->where('code', $programCode)->value('id');
                if (! $programId) {
                    $programId = DB::table('language_programs')->insertGetId([
                        'code' => $programCode, 'name' => $group,
                        'description' => 'Các lớp thường xuyên tại CS2 (dự kiến).',
                        'active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                foreach ($courses as $index => $name) {
                    $code = $programCode.'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                    if (DB::table('language_courses')->where('code', $code)->exists()) continue;
                    DB::table('language_courses')->insert([
                        'code' => $code, 'language_program_id' => $programId,
                        'name' => $key === 'NH' ? 'CS2 · Các lớp ngắn hạn (dự kiến)' : "CS2 · {$group} · {$name} (dự kiến)",
                        'description' => 'Danh mục tư vấn và ghi nhận chỉ tiêu tại CS2. Dự kiến; lịch khai giảng, học phí và điều kiện tuyển sinh sẽ được cập nhật sau.'
                            .($key === 'NH' ? ' Chưa xác định lớp ngắn hạn cụ thể.' : ''),
                        'active' => true, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep catalog records: learner registrations and KPI attribution may reference them.
    }
};
