<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AttendancePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            foreach ([
                'attendance' => ['Chấm công cá nhân', 'bi-fingerprint', 6],
                'attendance_management' => ['Quản lý chấm công', 'bi-calendar-check', 7],
            ] as $code => [$name, $icon, $sort]) {
                DB::table('modules')->insertOrIgnore(['code'=>$code, 'name'=>$name, 'icon'=>$icon, 'sort_order'=>$sort, 'created_at'=>now(), 'updated_at'=>now()]);
                $moduleId = DB::table('modules')->where('code', $code)->value('id');
                foreach (DB::table('roles')->get(['id','code']) as $role) {
                    $own = $code === 'attendance';
                    $manage = $role->code === 'admin';
                    DB::table('role_permissions')->insertOrIgnore([
                        'role_id'=>$role->id, 'module_id'=>$moduleId,
                        'can_view'=>$own || $manage, 'can_create'=>$own || $manage,
                        'can_update'=>!$own && $manage, 'can_delete'=>false, 'can_export'=>false,
                        'created_at'=>now(), 'updated_at'=>now(),
                    ]);
                }
            }
        });
    }
}
