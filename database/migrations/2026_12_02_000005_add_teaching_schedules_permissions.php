<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $now = now();
        DB::table('modules')->updateOrInsert(['code' => 'teaching_schedules'], [
            'name' => 'Lịch dạy', 'icon' => 'bi-calendar3', 'sort_order' => 32, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $moduleId = DB::table('modules')->where('code', 'teaching_schedules')->value('id');
        foreach (DB::table('roles')->get() as $role) {
            $manage = in_array($role->code, ['admin', 'staff'], true) || DB::table('users')->where('role_id', $role->id)->where('is_registrar', true)->whereNull('deleted_at')->exists();
            DB::table('role_permissions')->updateOrInsert(['role_id' => $role->id, 'module_id' => $moduleId], [
                'can_view' => true, 'can_create' => $manage, 'can_update' => $manage, 'can_delete' => $manage, 'can_export' => false,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $id = DB::table('modules')->where('code', 'teaching_schedules')->value('id');
        if ($id) {
            DB::table('user_permissions')->where('module_id', $id)->delete();
            DB::table('role_permissions')->where('module_id', $id)->delete();
            DB::table('modules')->where('id', $id)->delete();
        }
    }
};
