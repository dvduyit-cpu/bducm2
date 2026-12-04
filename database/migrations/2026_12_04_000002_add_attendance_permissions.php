<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        (new \Database\Seeders\AttendancePermissionsSeeder())->run();
    }

    public function down(): void
    {
        $ids = DB::table('modules')->whereIn('code', ['attendance','attendance_management'])->pluck('id');
        DB::table('user_permissions')->whereIn('module_id', $ids)->delete();
        DB::table('role_permissions')->whereIn('module_id', $ids)->delete();
        DB::table('modules')->whereIn('id', $ids)->delete();
    }
};
