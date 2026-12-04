<?php

namespace Tests\Feature;

use App\Http\Controllers\AttendanceController;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\AttendanceNetwork;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AttendanceTest extends TestCase
{
    private User $employee;
    private User $admin;
    private int $schedule;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite', 'database.connections.sqlite.database'=>':memory:', 'attendance.trusted_proxies'=>[]]);
        DB::purge('sqlite');
        foreach ([
            '2026_07_13_000001_create_personnels_table.php', '2026_07_13_000002_create_roles_table.php',
            '2026_07_13_000003_create_users_table.php', '2026_07_21_000002_create_system_settings_table.php',
            '2026_12_04_000001_create_attendance_tables.php',
            '2026_07_13_000005_create_modules_table.php',
            '2026_07_13_000006_create_role_permissions_table.php',
            '2026_07_13_000007_create_user_permissions_table.php',
        ] as $file) (require database_path('migrations/'.$file))->up();
        $this->travelTo(Carbon::parse('2026-12-04 07:15:00'));
        foreach (['admin', 'staff'] as $code) {
            $role = Role::create(['code'=>$code, 'name'=>$code]);
            $user = User::create(['role_id'=>$role->id, 'name'=>$code, 'email'=>$code.'@example.test', 'password'=>'password-test-123', 'active'=>true, 'must_change_password'=>false]);
            if ($code === 'admin') $this->admin = $user; else $this->employee = $user;
        }
        (new \Database\Seeders\AttendancePermissionsSeeder())->run();
        SystemSetting::updateOrCreate(['key'=>'attendance_networks'], ['value'=>'["192.168.10.0/24"]']);
        $this->schedule = $this->makeSchedule($this->employee->id, '2026-12-04');
        $this->actingAs($this->employee);
    }

    private function makeSchedule(int $user, string $date, int $shift = 1, float $credit = 0.5): int
    {
        return DB::table('attendance_schedules')->insertGetId([
            'user_id'=>$user, 'work_date'=>$date, 'shift_id'=>$shift, 'name'=>'Morning', 'in_open'=>'06:30:00',
            'in_close'=>'08:00:00', 'out_open'=>'11:00:00', 'out_close'=>'12:30:00', 'day_credit'=>$credit,
            'created_at'=>now(), 'updated_at'=>now(),
        ]);
    }

    private function punch(string $kind = 'in', ?int $id = null, string $ip = '192.168.10.20')
    {
        return $this->withServerVariables(['REMOTE_ADDR'=>$ip])->postJson(route('attendance.punch', $id ?? $this->schedule), [
            'kind'=>$kind, 'latitude'=>9.1769, 'longitude'=>105.1524, 'accuracy'=>12.5,
        ]);
    }

    public function test_valid_punch_records_server_time_ip_and_location_and_rejects_duplicate(): void
    {
        $this->punch()->assertRedirect();
        $row = DB::table('attendance_punches')->first();
        $this->assertSame('192.168.10.20', $row->ip_address);
        $this->assertSame('2026-12-04 07:15:00', $row->punched_at);
        $this->assertEquals(9.1769, $row->latitude);
        $this->assertEquals(12.5, $row->accuracy);
        $this->punch()->assertUnprocessable()->assertJsonValidationErrors('kind');
        $this->assertSame(1, DB::table('attendance_punches')->count());
    }

    public function test_wrong_network_cannot_be_bypassed_by_forwarded_header(): void
    {
        $this->withHeaders(['X-Forwarded-For'=>'192.168.10.20']);
        $this->punch(ip:'198.51.100.20')->assertUnprocessable()->assertJsonValidationErrors('network');
        $this->assertSame(0, DB::table('attendance_punches')->count());
    }

    public function test_time_and_ownership_are_checked_on_server(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 09:00:00'));
        $this->punch()->assertUnprocessable()->assertJsonValidationErrors('time');
        $this->travelTo(Carbon::parse('2026-12-04 07:15:00'));
        $other = $this->makeSchedule($this->admin->id, '2026-12-04');
        $this->punch(id:$other)->assertForbidden();
        $this->assertSame(0, DB::table('attendance_punches')->count());
    }

    public function test_checkout_without_checkin_is_allowed_but_still_requires_location(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 11:30:00'));
        $this->punch('out')->assertRedirect();
        $this->assertSame(['out'], DB::table('attendance_punches')->pluck('kind')->all());
        $this->withServerVariables(['REMOTE_ADDR'=>'192.168.10.20'])->postJson(route('attendance.punch', $this->schedule), ['kind'=>'out'])
            ->assertUnprocessable()->assertJsonValidationErrors(['latitude','longitude','accuracy']);
    }

    public function test_checkout_button_appears_at_checkout_time_without_checkin_and_counts_no_credit(): void
    {
        $this->getJson(route('attendance.state'))->assertOk()->assertJsonPath('next_kind', 'in');
        $this->travelTo(Carbon::parse('2026-12-04 11:30:00'));
        $this->getJson(route('attendance.state'))->assertOk()->assertJsonPath('next_kind', 'out');
        $this->automaticPunch('out')->assertOk()->assertJsonPath('next_kind', 'in');
        $this->automaticPunch('out')->assertUnprocessable()->assertJsonValidationErrors('kind');
        $request = Request::create('/attendance', 'GET', ['month'=>'2026-12']);
        $request->setUserResolver(fn () => $this->employee);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('attendance.index'));
        $this->assertEquals(0, app(AttendanceController::class)->index($request)->getData()['credits']->sum());
    }

    public function test_completed_pair_counts_credit_and_personal_report_ignores_other_user_filter(): void
    {
        $this->punch()->assertRedirect();
        $this->travelTo(Carbon::parse('2026-12-04 11:30:00'));
        $this->punch('out')->assertRedirect();
        $this->makeSchedule($this->admin->id, '2026-12-04');
        $request = Request::create('/attendance', 'GET', ['month'=>'2026-12','user_id'=>$this->admin->id]);
        $request->setUserResolver(fn () => $this->employee);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('attendance.index'));
        $view = app(AttendanceController::class)->index($request);
        $this->assertSame($this->employee->id, $view->getData()['userId']);
        $this->assertSame(1, $view->getData()['schedules']->count());
        $this->assertEquals(0.5, $view->getData()['credits']->sum());
    }

    public function test_only_admin_can_manage_attendance(): void
    {
        $this->getJson(route('attendance.admin'))->assertForbidden();
        $this->putJson(route('attendance.settings'), [])->assertForbidden();
        $this->postJson(route('attendance.sync'), [])->assertForbidden();
    }

    public function test_delegated_management_permissions_are_enforced_per_action(): void
    {
        $moduleId = DB::table('modules')->where('code','attendance_management')->value('id');
        DB::table('role_permissions')->where('role_id',$this->employee->role_id)->where('module_id',$moduleId)
            ->update(['can_view'=>true, 'can_create'=>true, 'can_update'=>false]);
        $this->getJson(route('attendance.network'))->assertForbidden();
        $this->putJson(route('attendance.settings'), [])->assertForbidden();
        $this->postJson(route('attendance.sync'), [])->assertUnprocessable();
        DB::table('role_permissions')->where('role_id',$this->employee->role_id)->where('module_id',$moduleId)
            ->update(['can_update'=>true]);
        $this->getJson(route('attendance.network'))->assertOk();
    }

    public function test_personal_override_can_disable_punching_without_disabling_history_permission(): void
    {
        $moduleId = DB::table('modules')->where('code','attendance')->value('id');
        DB::table('user_permissions')->insert([
            'user_id'=>$this->employee->id, 'module_id'=>$moduleId, 'can_view'=>true, 'can_create'=>false,
        ]);
        $this->assertTrue($this->employee->allowed('attendance','view'));
        $this->getJson(route('attendance.state'))->assertForbidden();
        $this->getJson(route('attendance.clock'))->assertForbidden();
        $this->automaticPunch()->assertForbidden();
        $this->punch()->assertForbidden();
    }

    public function test_permission_seeder_preserves_configured_permissions_on_repeated_runs(): void
    {
        $id = DB::table('modules')->where('code','attendance')->value('id');
        DB::table('role_permissions')->where('role_id',$this->employee->role_id)->where('module_id',$id)->update(['can_create'=>false]);
        (new \Database\Seeders\AttendancePermissionsSeeder())->run();
        $this->assertFalse($this->employee->allowed('attendance','create'));
        $this->assertSame(2, DB::table('modules')->count());
        $this->assertSame(4, DB::table('role_permissions')->count());
    }

    public function test_office_policy_accepts_four_punches_and_includes_entire_closing_minute(): void
    {
        $this->actingAs($this->admin)->putJson(route('attendance.settings'), [
            'networks'=>'192.168.10.0/24',
            'shifts'=>\App\Support\AdministrativeAttendancePolicy::SHIFTS,
        ])->assertRedirect();
        $this->postJson(route('attendance.sync'), [
            'month'=>'2026-12', 'user_ids'=>[$this->employee->id], 'weekdays'=>[1,2,3,4,5,6,7],
        ])->assertRedirect();
        $this->actingAs($this->employee);
        $this->travelTo(Carbon::parse('2026-12-04 06:59:59'));
        $this->automaticPunch()->assertUnprocessable()->assertJsonValidationErrors('time');
        foreach ([['07:00:00','in'], ['11:59:59','out'], ['13:00:59','in'], ['23:59:59','out']] as [$time,$kind]) {
            $this->travelTo(Carbon::parse('2026-12-04 '.$time));
            $this->automaticPunch($kind)->assertOk();
        }
        $this->assertSame(4, DB::table('attendance_punches')->count());
        $this->assertSame('11:59:59', DB::table('attendance_shifts')->where('name','Sáng')->value('out_close'));
        $request = Request::create('/attendance', 'GET', ['month'=>'2026-12']);
        $request->setUserResolver(fn () => $this->employee);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('attendance.index'));
        $this->assertEquals(1, app(AttendanceController::class)->index($request)->getData()['credits']->sum());
    }

    public function test_sync_is_repeatable_and_preserves_punched_and_past_schedules(): void
    {
        $this->punch()->assertRedirect();
        $past = $this->makeSchedule($this->employee->id, '2026-12-03');
        $this->actingAs($this->admin);
        DB::table('attendance_shifts')->insert([
            'id'=>1, 'name'=>'Updated', 'in_open'=>'06:00:00', 'in_close'=>'08:30:00',
            'out_open'=>'11:00:00', 'out_close'=>'13:00:00', 'day_credit'=>0.5,
        ]);
        $data = ['month'=>'2026-12', 'user_ids'=>[$this->employee->id], 'weekdays'=>[1,2,3,4,5]];
        $this->postJson(route('attendance.sync'), $data)->assertRedirect();
        $count = DB::table('attendance_schedules')->count();
        $this->postJson(route('attendance.sync'), $data)->assertRedirect();
        $this->assertSame($count, DB::table('attendance_schedules')->count());
        $this->assertSame('Morning', DB::table('attendance_schedules')->where('id', $this->schedule)->value('name'));
        $this->assertTrue(DB::table('attendance_schedules')->where('id', $past)->exists());
        $this->assertSame(1, DB::table('attendance_punches')->count());
    }

    public function test_settings_validate_network_and_clock_order(): void
    {
        $this->actingAs($this->admin);
        $data = ['networks'=>'not-an-ip', 'shifts'=>[['name'=>'Morning','in_open'=>'06:30','in_close'=>'08:00','out_open'=>'11:00','out_close'=>'12:30','day_credit'=>0.5]]];
        $this->putJson(route('attendance.settings'), $data)->assertUnprocessable()->assertJsonValidationErrors('networks');
        $data['networks'] = '203.0.113.20 2001:db8::/32';
        $this->putJson(route('attendance.settings'), $data)->assertRedirect();
        $this->assertSame(1, DB::table('attendance_shifts')->count());
        $data['shifts'][0]['out_close'] = '05:00';
        $this->putJson(route('attendance.settings'), $data)->assertUnprocessable()->assertJsonValidationErrors('shifts.0.in_open');
    }

    public function test_trusted_proxy_uses_rightmost_untrusted_ip_and_validates_ipv6(): void
    {
        config(['attendance.trusted_proxies'=>['10.0.0.0/8']]);
        $request = Request::create('/', server:['REMOTE_ADDR'=>'10.0.0.2','HTTP_X_FORWARDED_FOR'=>'192.168.10.20, 198.51.100.9']);
        $this->assertSame('198.51.100.9', AttendanceNetwork::clientIp($request));
        $this->assertTrue(AttendanceNetwork::valid('2001:db8::/32'));
        $this->assertFalse(AttendanceNetwork::valid('192.168.1.0/99'));
        $this->assertTrue(AttendanceNetwork::allowed('2001:db8::1', ['2001:db8::/32']));
        $this->assertFalse((bool) AttendanceNetwork::allowed('192.168.10.20', []));
    }

    public function test_no_network_configuration_blocks_attendance(): void
    {
        SystemSetting::where('key', 'attendance_networks')->delete();
        $this->punch()->assertUnprocessable()->assertJsonValidationErrors('network');
        $this->assertSame(0, DB::table('attendance_punches')->count());
    }

    public function test_only_admin_can_detect_network_and_browser_cannot_spoof_detected_ip(): void
    {
        $this->getJson(route('attendance.network'))->assertForbidden();
        $this->actingAs($this->admin)->withServerVariables(['REMOTE_ADDR'=>'192.168.10.20'])
            ->withHeaders(['X-Forwarded-For'=>'203.0.113.88'])
            ->getJson(route('attendance.network'))->assertOk()
            ->assertJson(['ip'=>'192.168.10.20','private'=>true,'allowed'=>true])
            ->assertHeader('Cache-Control','no-store, private');
    }

    public function test_exact_office_ip_does_not_allow_other_ip_and_universal_ranges_are_blocked(): void
    {
        $this->assertTrue(AttendanceNetwork::allowed('113.176.92.14',['113.176.92.14']));
        $this->assertFalse(AttendanceNetwork::allowed('113.176.92.15',['113.176.92.14']));
        $this->assertFalse(AttendanceNetwork::allowed('113.176.92.14',['0.0.0.0/0']));
        $this->assertFalse(AttendanceNetwork::allowed('2001:db8::1',['::/0']));
        $this->assertFalse(AttendanceNetwork::allowed('113.176.92.14',['invalid']));
    }

    private function automaticPunch(string $kind = 'in')
    {
        return $this->withServerVariables(['REMOTE_ADDR'=>'192.168.10.20'])->postJson(route('attendance.auto-punch'), [
            'kind'=>$kind, 'latitude'=>9.1769, 'longitude'=>105.1524, 'accuracy'=>12.5,
        ]);
    }

    public function test_buttons_automatically_choose_morning_and_afternoon_from_server_time(): void
    {
        $afternoon = $this->makeSchedule($this->employee->id, '2026-12-04', 2);
        DB::table('attendance_schedules')->where('id', $afternoon)->update([
            'name'=>'Afternoon','in_open'=>'12:30:00','in_close'=>'14:00:00','out_open'=>'16:30:00','out_close'=>'18:00:00',
        ]);
        $this->automaticPunch()->assertOk()->assertJsonPath('next_kind', 'out');
        $request = Request::create('/attendance/check');
        $request->setUserResolver(fn () => $this->employee);
        $this->assertSame('out', app(AttendanceController::class)->clock($request)->getData()['nextKind']);
        $this->travelTo(Carbon::parse('2026-12-04 11:30:00'));
        $this->automaticPunch('out')->assertOk()->assertJsonPath('next_kind', 'in');
        $this->assertSame('in', app(AttendanceController::class)->clock($request)->getData()['nextKind']);
        $this->travelTo(Carbon::parse('2026-12-04 13:00:00'));
        $this->automaticPunch()->assertOk()->assertJsonPath('next_kind', 'out');
        $this->travelTo(Carbon::parse('2026-12-04 17:00:00'));
        $this->automaticPunch('out')->assertOk()->assertJsonPath('next_kind', 'in');
        $this->assertSame(2, DB::table('attendance_punches')->where('schedule_id',$this->schedule)->count());
        $this->assertSame(2, DB::table('attendance_punches')->where('schedule_id',$afternoon)->count());
        $this->automaticPunch('out')->assertUnprocessable()->assertJsonValidationErrors('kind');
    }

    public function test_automatic_punch_explains_missing_schedule_and_outside_hours(): void
    {
        $this->travelTo(Carbon::parse('2026-12-05 07:00:00'));
        $this->automaticPunch()->assertUnprocessable()->assertJsonValidationErrors('schedule');
        $this->travelTo(Carbon::parse('2026-12-04 09:00:00'));
        $this->automaticPunch()->assertUnprocessable()->assertJsonValidationErrors('time');
    }

    public function test_automatic_punch_refuses_ambiguous_overlapping_shifts_and_wrong_network(): void
    {
        $this->makeSchedule($this->employee->id, '2026-12-04', 2);
        $this->automaticPunch()->assertUnprocessable()->assertJsonValidationErrors('schedule');
        DB::table('attendance_schedules')->where('shift_id',2)->delete();
        SystemSetting::where('key','attendance_networks')->update(['value'=>'[]']);
        $this->automaticPunch()->assertUnprocessable()->assertJsonValidationErrors('network');
        $this->assertSame(0, DB::table('attendance_punches')->count());
    }

    public function test_total_credit_is_capped_per_day_and_incomplete_shift_has_no_credit(): void
    {
        $second = $this->makeSchedule($this->employee->id, '2026-12-04', 2, 1);
        $incomplete = $this->makeSchedule($this->employee->id, '2026-12-05', 1, 1);
        foreach ([$this->schedule, $second, $incomplete] as $schedule) {
            foreach ($schedule === $incomplete ? ['in'] : ['in','out'] as $kind) {
                DB::table('attendance_punches')->insert([
                    'schedule_id'=>$schedule, 'kind'=>$kind, 'punched_at'=>now(), 'ip_address'=>'192.168.10.20',
                    'latitude'=>9.1, 'longitude'=>105.1, 'accuracy'=>10,
                ]);
            }
        }
        $request = Request::create('/attendance', 'GET', ['month'=>'2026-12']);
        $request->setUserResolver(fn () => $this->employee);
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('attendance.index'));
        $credits = app(AttendanceController::class)->index($request)->getData()['credits'];
        $this->assertEquals(1, $credits->get('2026-12-04'));
        $this->assertEquals(0, $credits->get('2026-12-05'));
        $this->assertEquals(1, $credits->sum());
    }
}
