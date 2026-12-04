<?php

namespace Tests\Feature;

use App\Models\LanguageClass;
use App\Models\Role;
use App\Models\TeachingSchedule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class TeachingScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('roles', function (Blueprint $t) { $t->id(); $t->string('code'); $t->string('name'); $t->timestamps(); });
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('role_id'); $t->string('name'); $t->string('email'); $t->string('password');
            $t->boolean('active')->default(true); $t->boolean('is_registrar')->default(false); $t->boolean('is_instructor')->default(false);
            $t->boolean('must_change_password')->default(false); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('language_classes', function (Blueprint $t) { $t->id(); $t->string('code'); $t->string('name'); $t->timestamps(); $t->softDeletes(); });
        Schema::create('modules', function (Blueprint $t) { $t->id(); $t->string('code'); $t->string('name')->nullable(); $t->string('icon')->nullable(); $t->integer('sort_order')->default(0); $t->timestamps(); });
        foreach (['role_permissions' => 'role_id', 'user_permissions' => 'user_id'] as $table => $owner) {
            Schema::create($table, function (Blueprint $t) use ($owner) { $t->id(); $t->unsignedBigInteger($owner); $t->unsignedBigInteger('module_id'); foreach (['view','create','update','delete','export'] as $action) $t->boolean('can_'.$action)->default(false); $t->timestamps(); });
        }
        Schema::create('user_preferences', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('user_id'); $t->string('key'); $t->text('value')->nullable(); });
        Schema::create('administrative_weekly_periods', function (Blueprint $t) { $t->id(); $t->softDeletes(); });
        Schema::create('administrative_weekly_period_user', function (Blueprint $t) { $t->unsignedBigInteger('period_id'); $t->unsignedBigInteger('user_id'); });
        (require database_path('migrations/2026_12_02_000001_create_teaching_schedules_table.php'))->up();
        (require database_path('migrations/2026_12_02_000002_add_times_to_teaching_schedules.php'))->up();
        (require database_path('migrations/2026_12_02_000003_add_external_teacher_to_teaching_schedules.php'))->up();
        (require database_path('migrations/2026_12_02_000004_add_free_class_to_teaching_schedules.php'))->up();
        foreach (['admin', 'staff', 'teacher'] as $code) Role::forceCreate(['code' => $code, 'name' => $code]);
        (require database_path('migrations/2026_12_02_000005_add_teaching_schedules_permissions.php'))->up();
        LanguageClass::create(['code' => 'TEST-A1', 'name' => 'Lớp A1']);
    }

    private function account(string $role, bool $registrar = false): User
    {
        return User::create([
            'name' => 'Test '.$role, 'email' => uniqid().'@example.test', 'password' => 'test-password-123',
            'role_id' => Role::where('code', $role)->firstOrFail()->id,
            'active' => true, 'is_registrar' => $registrar, 'must_change_password' => false,
        ]);
    }

    private function payload(): array
    {
        return [
            'teaching_date' => '2026-12-02', 'session' => 'morning', 'start_period' => 1, 'end_period' => 2,
            'period_count' => 2, 'period_minutes' => 45, 'start_time' => '08:00', 'end_time' => '09:30',
            'language_class_id' => LanguageClass::firstOrFail()->id,
            'teacher_user_id' => $this->account('teacher')->id,
            'content' => 'Luyện nói A1', 'room' => 'Phòng kiểm thử 901', 'notes' => 'Mang giáo trình',
        ];
    }

    public function test_registrar_can_create_edit_and_delete_schedule(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors()->assertRedirect();
        $schedule = TeachingSchedule::where('teacher_user_id', $data['teacher_user_id'])->firstOrFail();
        $this->put(route('teaching-schedules.update', $schedule), array_replace($data, ['content' => 'Ôn tập']))->assertSessionHasNoErrors();
        $this->assertSame('Ôn tập', $schedule->fresh()->content);
        $this->delete(route('teaching-schedules.destroy', $schedule))->assertRedirect();
        $this->assertDatabaseMissing('teaching_schedules', ['id' => $schedule->id]);
    }

    public function test_teachers_and_staff_can_only_view_even_with_registrar_flag_on_teacher(): void
    {
        $data = $this->payload();
        $schedule = TeachingSchedule::create($data);
        $teacher = User::findOrFail($data['teacher_user_id']);
        $teacher->update(['is_registrar' => true]);
        foreach ([$teacher, $this->account('staff')] as $viewer) {
            $response = $this->actingAs($viewer)->get(route('teaching-schedules.index', ['week' => '2026-12-02']))
                ->assertOk()->assertDontSee('id="scheduleForm"', false);
            if ($viewer->id === $teacher->id) $response->assertSee('Luyện nói A1');
            else $response->assertDontSee('Luyện nói A1');
            $this->post(route('teaching-schedules.store'), $data)->assertForbidden();
            $this->put(route('teaching-schedules.update', $schedule), $data)->assertForbidden();
            $this->delete(route('teaching-schedules.destroy', $schedule))->assertForbidden();
        }
    }

    public function test_duration_and_teacher_room_class_conflicts_are_rejected(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        $this->post(route('teaching-schedules.store'), array_replace($data, ['end_time' => '09:00']))->assertSessionHasErrors('end_time');
        TeachingSchedule::create($data);
        $this->post(route('teaching-schedules.store'), array_replace($data, ['room' => 'Khác']))->assertSessionHasErrors('start_time');
        $secondTeacher = $this->account('teacher');
        $otherClass = LanguageClass::firstOrFail()->replicate();
        $otherClass->code = 'TEST-'.uniqid();
        $otherClass->save();
        $this->post(route('teaching-schedules.store'), array_replace($data, ['teacher_user_id' => $secondTeacher->id, 'language_class_id' => $otherClass->id]))->assertSessionHasErrors('start_time');
        $this->post(route('teaching-schedules.store'), array_replace($data, ['teacher_user_id' => $secondTeacher->id, 'room' => 'Khác']))->assertSessionHasErrors('start_time');
        $this->flushSession();
        $this->post(route('teaching-schedules.store'), array_replace($data, ['start_time' => '09:30', 'end_time' => '11:00']))->assertSessionHasNoErrors();
        $this->post(route('teaching-schedules.store'), array_replace($data, ['start_time' => '06:30', 'end_time' => '08:00']))->assertSessionHasNoErrors();
    }

    public function test_week_has_seven_day_sections_and_24_hour_selectors(): void
    {
        $this->get(route('teaching-schedules.index'))->assertRedirect(route('login'));
        $response = $this->actingAs($this->account('staff', true))->get(route('teaching-schedules.index', ['week' => '2026-12-02']));
        $response->assertOk()->assertSee('30/11/2026')->assertSee('06/12/2026');
        $this->assertSame(7, substr_count($response->getContent(), 'class="schedule-edit add-slot no-print d-block mx-auto"'));
        foreach (['DATE','DAY','TIME','CLASS','TEACHING CONTENT','ROOM','TEACHER','NOTES'] as $heading) $response->assertSee('>'.$heading.'</th>', false);
        $response->assertSee('value="23"', false)->assertSee('name="period_count"', false)->assertSee('id="duration30"', false)->assertSee('id="duration45"', false);
    }

    public function test_sunday_schedule_is_visible_and_other_weeks_are_excluded(): void
    {
        $data = $this->payload();
        TeachingSchedule::create(array_replace($data, ['teaching_date' => '2026-12-06', 'content' => 'Bài học Chủ nhật']));
        TeachingSchedule::create(array_replace($data, ['teaching_date' => '2026-12-07', 'content' => 'Bài học tuần sau']));
        $this->actingAs($this->account('staff', true))->get(route('teaching-schedules.index', ['week' => '2026-12-02']))
            ->assertOk()->assertSee('Bài học Chủ nhật')->assertDontSee('Bài học tuần sau');
    }

    public function test_flexible_evening_period_count_and_30_minute_lessons(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['session' => 'evening', 'period_count' => 6, 'period_minutes' => 30, 'start_time' => '18:00', 'end_time' => '21:00']);
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teaching_schedules', ['period_count' => 6, 'period_minutes' => 30, 'start_time' => '18:00', 'end_time' => '21:00']);
        $this->get(route('teaching-schedules.index', ['week' => '2026-12-02']))->assertOk()->assertSee('18:00 – 21:00')->assertSee('6 tiết');
    }

    public function test_invalid_clocks_durations_and_cross_session_overlap_are_rejected(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        foreach ([['start_time' => '24:00'], ['end_time' => '07:00'], ['period_minutes' => 60]] as $invalid) {
            $this->post(route('teaching-schedules.store'), array_replace($data, $invalid))->assertSessionHasErrors(array_key_first($invalid));
        }
        TeachingSchedule::create($data);
        $this->post(route('teaching-schedules.store'), array_replace($data, ['session' => 'afternoon', 'start_time' => '08:30', 'end_time' => '10:00']))->assertSessionHasErrors('start_time');
    }

    public function test_legacy_schedule_keeps_periods_and_can_be_given_times(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        $legacy = TeachingSchedule::create(array_diff_key($data, array_flip(['start_time', 'end_time', 'period_count', 'period_minutes'])));
        $this->get(route('teaching-schedules.index', ['week' => $data['teaching_date']]))->assertOk()->assertSee('Chưa đặt giờ');
        $this->put(route('teaching-schedules.update', $legacy), $data)->assertSessionHasNoErrors();
        $this->assertSame('08:00', $legacy->fresh()->start_time);
    }

    public function test_external_teacher_is_only_stored_on_schedule_and_can_switch_to_account(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['teacher_type' => 'external', 'external_teacher_name' => 'Ms. External', 'teacher_user_id' => null]);
        $usersBefore = User::count();
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $schedule = TeachingSchedule::firstOrFail();
        $this->assertNull($schedule->teacher_user_id);
        $this->assertSame('Ms. External', $schedule->external_teacher_name);
        $this->assertSame($usersBefore, User::count());
        $this->get(route('teaching-schedules.index', ['week' => $data['teaching_date']]))->assertOk()->assertSee('Ms. External');
        $teacher = $this->account('teacher');
        $this->put(route('teaching-schedules.update', $schedule), array_replace($data, ['teacher_type' => 'account', 'teacher_user_id' => $teacher->id]))->assertSessionHasNoErrors();
        $this->assertNull($schedule->fresh()->external_teacher_name);
        $this->assertSame($teacher->id, $schedule->fresh()->teacher_user_id);
        $this->put(route('teaching-schedules.update', $schedule), $data)->assertSessionHasNoErrors();
        $this->assertNull($schedule->fresh()->teacher_user_id);
    }

    public function test_external_teacher_name_conflicts_but_different_external_teachers_can_teach_together(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['teacher_type' => 'external', 'external_teacher_name' => 'Ms. External', 'teacher_user_id' => null]);
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $other = LanguageClass::create(['code' => 'OTHER', 'name' => 'Other']);
        $second = array_replace($data, ['room' => 'Other room', 'language_class_id' => $other->id, 'external_teacher_name' => ' ms. external ']);
        $this->post(route('teaching-schedules.store'), $second)->assertSessionHasErrors('start_time');
        $this->flushSession();
        $this->post(route('teaching-schedules.store'), array_replace($second, ['external_teacher_name' => 'Another teacher']))->assertSessionHasNoErrors();
    }

    public function test_teacher_sees_own_grid_even_if_filter_requests_another_teacher(): void
    {
        $data = $this->payload();
        TeachingSchedule::create($data);
        $other = $this->account('teacher');
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => $other->id, 'content' => 'Other private lesson']));
        $this->actingAs(User::findOrFail($data['teacher_user_id']))
            ->get(route('teaching-schedules.index', ['week' => $data['teaching_date'], 'teacher' => $other->id]))
            ->assertOk()->assertSee('Luyện nói A1')->assertDontSee('Other private lesson')->assertSee('LỊCH GIẢNG DẠY CỦA TÔI');
    }

    public function test_server_derives_period_count_from_clock_and_requires_teacher_identity(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['period_count' => 99, 'period_minutes' => 30, 'end_time' => '10:00']);
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(4, TeachingSchedule::firstOrFail()->period_count);
        $this->post(route('teaching-schedules.store'), array_replace($data, ['teacher_type' => 'external', 'external_teacher_name' => '   ']))->assertSessionHasErrors('external_teacher_name');
        $this->post(route('teaching-schedules.store'), array_replace($data, ['teacher_user_id' => null]))->assertSessionHasErrors('teacher_user_id');
    }

    public function test_free_class_stays_on_schedule_and_appears_in_grid_and_suggestions(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['language_class_id' => null, 'class_name' => 'English outside school']);
        $before = LanguageClass::count();
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame($before, LanguageClass::count());
        $this->assertDatabaseHas('teaching_schedules', ['language_class_id' => null, 'class_name' => 'English outside school']);
        $this->get(route('teaching-schedules.index', ['week' => '2026-12-02']))->assertOk()->assertSee('English outside school')->assertSee('id="saveDraft"', false)->assertSee('modal-xl');
    }

    public function test_monday_wednesday_friday_recurrence_creates_only_selected_dates(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['teaching_date' => '2026-11-30', 'repeat' => 1, 'repeat_weekdays' => [1,3,5], 'repeat_until' => '2026-12-11']);
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(6, TeachingSchedule::count());
        $dates = TeachingSchedule::orderBy('teaching_date')->get()->map(fn ($item) => $item->teaching_date->toDateString())->all();
        $this->assertSame(['2026-11-30','2026-12-02','2026-12-04','2026-12-07','2026-12-09','2026-12-11'], $dates);
    }

    public function test_recurrence_conflict_does_not_save_any_part_of_batch(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        TeachingSchedule::create(array_replace($data, ['teaching_date' => '2026-12-04']));
        $this->post(route('teaching-schedules.store'), array_replace($data, ['repeat' => 1, 'repeat_weekdays' => [1,3,5], 'repeat_until' => '2026-12-11']))->assertSessionHasErrors('start_time');
        $this->assertSame(1, TeachingSchedule::count());
    }

    public function test_repeat_requires_days_and_end_date_and_updates_do_not_duplicate(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        $this->post(route('teaching-schedules.store'), $data + ['repeat' => 1])->assertSessionHasErrors(['repeat_until','repeat_weekdays']);
        $this->post(route('teaching-schedules.store'), $data + ['repeat' => 1, 'repeat_weekdays' => [2], 'repeat_until' => '2028-01-01'])->assertSessionHasErrors('repeat_until');
        $schedule = TeachingSchedule::create($data);
        $this->put(route('teaching-schedules.update', $schedule), $data + ['repeat' => 1, 'repeat_weekdays' => [2], 'repeat_until' => '2026-12-10'])->assertSessionHasErrors('repeat');
        $this->assertSame(1, TeachingSchedule::count());
    }

    public function test_same_free_class_conflicts_but_different_free_classes_do_not(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['language_class_id' => null, 'class_name' => 'Free class']);
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $second = array_replace($data, ['teacher_user_id' => $this->account('teacher')->id, 'room' => 'Another room']);
        $this->post(route('teaching-schedules.store'), $second)->assertSessionHasErrors('start_time');
        $this->flushSession();
        $this->post(route('teaching-schedules.store'), array_replace($second, ['class_name' => 'Other free class']))->assertSessionHasNoErrors();
    }

    public function test_repeat_can_use_different_wednesday_hours_with_correct_counts(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = array_replace($this->payload(), ['teaching_date' => '2026-12-01', 'session' => 'evening', 'start_time' => '18:00', 'end_time' => '20:15', 'repeat' => 1, 'repeat_weekdays' => [2,3,4], 'repeat_until' => '2026-12-10', 'repeat_times' => [3 => ['start_time' => '17:00', 'end_time' => '18:30', 'session' => 'afternoon']]]);
        $this->post(route('teaching-schedules.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(6, TeachingSchedule::count());
        foreach (TeachingSchedule::all() as $lesson) {
            $wednesday = $lesson->teaching_date->dayOfWeekIso === 3;
            $this->assertSame($wednesday ? '17:00' : '18:00', $lesson->start_time);
            $this->assertSame($wednesday ? 2 : 3, $lesson->period_count);
            $this->assertSame($wednesday ? 'afternoon' : 'evening', $lesson->session);
        }
    }

    public function test_conflict_uses_custom_weekday_hours_and_rolls_back_batch(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        TeachingSchedule::create(array_replace($data, ['start_time' => '16:30', 'end_time' => '17:15']));
        $this->post(route('teaching-schedules.store'), array_replace($data, ['teaching_date' => '2026-12-01', 'start_time' => '18:00', 'end_time' => '20:15', 'repeat' => 1, 'repeat_weekdays' => [2,3,4], 'repeat_until' => '2026-12-10', 'repeat_times' => [3 => ['start_time' => '17:00', 'end_time' => '18:30', 'session' => 'afternoon']]]))->assertSessionHasErrors('start_time');
        $this->assertSame(1, TeachingSchedule::count());
    }

    public function test_invalid_custom_time_is_rejected_before_any_schedule_is_saved(): void
    {
        $this->actingAs($this->account('staff', true));
        $this->post(route('teaching-schedules.store'), $this->payload() + ['repeat' => 1, 'repeat_weekdays' => [3], 'repeat_until' => '2026-12-10', 'repeat_times' => [3 => ['start_time' => '18:00', 'end_time' => '17:00', 'session' => 'evening']]])->assertSessionHasErrors('repeat_times.3.end_time');
        $this->assertSame(0, TeachingSchedule::count());
    }

    public function test_name_filter_finds_account_and_external_teachers_and_stays_in_week_links(): void
    {
        $data = $this->payload();
        $teacher = User::findOrFail($data['teacher_user_id']);
        $teacher->update(['name' => 'Anna Teacher']);
        TeachingSchedule::create($data);
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => null, 'external_teacher_name' => 'Anna Outside', 'content' => 'External lesson']));
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => null, 'external_teacher_name' => 'Other teacher', 'content' => 'Unrelated lesson']));
        $this->actingAs($this->account('staff', true))->get(route('teaching-schedules.index', ['week' => $data['teaching_date'], 'teacher_name' => 'Anna']))
            ->assertOk()->assertSee('Anna Teacher')->assertSee('Anna Outside')->assertDontSee('Unrelated lesson')->assertSee('teacher_name=Anna');
    }

    public function test_registrar_bulk_delete_removes_only_selected_schedules_and_preserves_filter(): void
    {
        $this->actingAs($this->account('staff', true));
        $data = $this->payload();
        $first = TeachingSchedule::create($data);
        $second = TeachingSchedule::create(array_replace($data, ['teaching_date' => '2026-12-03']));
        $keep = TeachingSchedule::create(array_replace($data, ['teaching_date' => '2026-12-04']));
        $this->delete(route('teaching-schedules.bulk-destroy'), ['ids' => [$first->id,$second->id], 'week' => '2026-11-30', 'teacher_name' => 'Anna'])
            ->assertSessionHasNoErrors()->assertRedirect(route('teaching-schedules.index', ['week' => '2026-11-30', 'teacher_name' => 'Anna']));
        $this->assertDatabaseMissing('teaching_schedules', ['id' => $first->id]);
        $this->assertDatabaseMissing('teaching_schedules', ['id' => $second->id]);
        $this->assertDatabaseHas('teaching_schedules', ['id' => $keep->id]);
    }

    public function test_bulk_delete_denies_viewers_and_rejects_invalid_or_empty_selection(): void
    {
        $data = $this->payload();
        $schedule = TeachingSchedule::create($data);
        foreach ([$this->account('staff'), $this->account('teacher')] as $viewer) {
            $this->actingAs($viewer)->delete(route('teaching-schedules.bulk-destroy'), ['ids' => [$schedule->id], 'week' => '2026-11-30'])->assertForbidden();
        }
        $this->actingAs($this->account('staff', true));
        $this->delete(route('teaching-schedules.bulk-destroy'), ['ids' => [], 'week' => '2026-11-30'])->assertSessionHasErrors('ids');
        $this->delete(route('teaching-schedules.bulk-destroy'), ['ids' => [$schedule->id,999999], 'week' => '2026-11-30'])->assertSessionHasErrors('ids.1');
        $this->assertDatabaseHas('teaching_schedules', ['id' => $schedule->id]);
    }

    public function test_manage_view_has_bulk_selection_and_center_teacher_combobox(): void
    {
        $this->actingAs($this->account('staff', true));
        TeachingSchedule::create($this->payload());
        $response = $this->get(route('teaching-schedules.index', ['week' => '2026-12-02']));
        $response->assertOk()->assertSee('id="scheduleBulkForm"', false)->assertSee('class="form-check-input schedule-select"', false)
            ->assertSee('Giáo viên trung tâm')->assertSee('id="center_teacher_name"', false)->assertSee('data-teacher-id=', false)->assertSee('schedule-filter-grid')->assertDontSee('Giáo viên có tài khoản');
    }

    public function test_personal_schedule_uses_account_id_even_for_identical_teacher_names(): void
    {
        $data = $this->payload();
        $teacher = User::findOrFail($data['teacher_user_id']);
        $other = $this->account('teacher');
        $other->update(['name' => $teacher->name]);
        TeachingSchedule::create(array_replace($data, ['content' => 'My assigned lesson']));
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => $other->id, 'content' => 'Other account lesson']));
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => null, 'external_teacher_name' => $teacher->name, 'content' => 'External teacher lesson']));
        $response = $this->actingAs($teacher)->get(route('teaching-schedules.index', ['week' => $data['teaching_date'], 'teacher' => $other->id, 'teacher_name' => 'unrelated filter']));
        $response->assertOk()->assertSee('My assigned lesson')->assertDontSee('Other account lesson')->assertDontSee('External teacher lesson')
            ->assertDontSee('id="teacherFilter"', false)->assertDontSee('id="scheduleBulkForm"', false)->assertDontSee('id="newSchedule"', false);
        $response->assertViewHas('teachers', fn ($teachers) => $teachers->pluck('id')->all() === [$teacher->id]);
    }

    public function test_staff_instructor_also_has_own_schedule_and_teacher_without_assignment_sees_empty_week(): void
    {
        $data = $this->payload();
        TeachingSchedule::create($data);
        $instructor = $this->account('staff');
        $instructor->update(['is_instructor' => true]);
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => $instructor->id, 'content' => 'Staff instructor lesson']));
        $this->actingAs($instructor)->get(route('teaching-schedules.index', ['week' => $data['teaching_date']]))
            ->assertOk()->assertSee('Staff instructor lesson')->assertDontSee('Luyện nói A1');
        $this->actingAs($this->account('teacher'))->get(route('teaching-schedules.index', ['week' => $data['teaching_date']]))
            ->assertOk()->assertSee('Chưa có lịch dạy')->assertDontSee('Staff instructor lesson')->assertDontSee('Luyện nói A1');
    }

    public function test_personal_staff_account_never_sees_another_accounts_schedule(): void
    {
        $data = $this->payload();
        TeachingSchedule::create($data);
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => null, 'external_teacher_name' => 'Outside teacher', 'content' => 'External lesson']));
        $staff = $this->account('staff');
        $this->actingAs($staff)->get(route('teaching-schedules.index', ['week' => $data['teaching_date'], 'teacher' => $data['teacher_user_id']]))
            ->assertOk()->assertSee('LỊCH GIẢNG DẠY CỦA TÔI')->assertSee('Chưa có lịch dạy')->assertDontSee('Luyện nói A1')->assertDontSee('External lesson')
            ->assertDontSee('id="teacherFilter"', false)->assertDontSee('id="scheduleBulkForm"', false);
        $this->actingAs($this->account('staff', true))->get(route('teaching-schedules.index', ['week' => $data['teaching_date']]))
            ->assertOk()->assertSee('Luyện nói A1')->assertSee('External lesson');
    }

    public function test_permission_module_is_registered_in_training_group(): void
    {
        $module = \App\Models\Module::where('code','teaching_schedules')->firstOrFail();
        $this->assertSame('Lịch dạy', $module->name);
        $this->assertSame(['view','create','update','delete'], \App\Support\ModulePermissionCatalog::actionsFor($module->code));
        $groups = \App\Support\ModulePermissionCatalog::grouped(collect([$module]));
        $this->assertSame('Đào tạo', $groups[0]['name']);
    }

    public function test_personal_page_is_private_even_for_registrar_and_admin_in_both_views(): void
    {
        $data = $this->payload();
        TeachingSchedule::create(array_replace($data, ['content' => 'Other teachers lesson']));
        foreach ([$this->account('staff', true), $this->account('admin')] as $manager) {
            $own = TeachingSchedule::create(array_replace($data, ['teacher_user_id' => $manager->id, 'content' => 'My management account lesson']));
            foreach (['table','calendar'] as $view) {
                $response = $this->actingAs($manager)->get(route('teaching-schedules.personal', ['week' => $data['teaching_date'], 'month' => '2026-12', 'view' => $view, 'teacher' => $data['teacher_user_id'], 'personal' => 0]));
                $response->assertOk()->assertSee('My management account lesson')->assertDontSee('Other teachers lesson')
                    ->assertDontSee('id="newSchedule"', false)->assertDontSee('id="scheduleBulkForm"', false)
                    ->assertDontSee('id="teacherFilter"', false)->assertViewHas('personalSchedule', true);
                if ($view === 'calendar') $response->assertSee('class="teaching-calendar"', false)->assertSee('id="teachingDetail'.$own->id.'"', false);
                $response->assertViewHas('schedules', fn ($days) => $days->flatten(1)->every(fn ($lesson) => $lesson->teacher_user_id === $manager->id));
            }
            $own->delete();
        }
    }

    public function test_calendar_contains_only_own_lessons_in_month_and_navigation_keeps_personal_route(): void
    {
        $data = $this->payload();
        TeachingSchedule::create(array_replace($data, ['content' => 'My December lesson']));
        TeachingSchedule::create(array_replace($data, ['teaching_date' => '2026-10-01', 'content' => 'My October lesson']));
        $other = TeachingSchedule::create(array_replace($data, ['teacher_user_id' => $this->account('teacher')->id, 'content' => 'Other December lesson']));
        $this->actingAs(User::findOrFail($data['teacher_user_id']))->get(route('teaching-schedules.personal', ['view' => 'calendar', 'month' => '2026-12']))
            ->assertOk()->assertSee('My December lesson')->assertDontSee('My October lesson')->assertDontSee('Other December lesson')
            ->assertDontSee('id="teachingDetail'.$other->id.'"', false)->assertSee('my-teaching-schedules?view=calendar')->assertSee('Dạng bảng')->assertSee('Dạng lịch');
    }

    public function test_revoking_view_denies_personal_and_shared_routes(): void
    {
        $viewer = $this->account('staff');
        $moduleId = \App\Models\Module::where('code','teaching_schedules')->value('id');
        DB::table('role_permissions')->where('role_id',$viewer->role_id)->where('module_id',$moduleId)->update(['can_view'=>false]);
        $this->actingAs($viewer)->get(route('teaching-schedules.personal'))->assertForbidden();
        $this->get(route('teaching-schedules.index'))->assertForbidden();
        \App\Models\UserPermission::create(['user_id'=>$viewer->id,'module_id'=>$moduleId,'can_view'=>true]);
        $this->get(route('teaching-schedules.personal'))->assertOk();
    }

    public function test_registrar_with_view_only_permission_cannot_mutate_or_see_mutation_buttons(): void
    {
        $registrar = $this->account('staff', true);
        $data = $this->payload();
        $schedule = TeachingSchedule::create($data);
        \App\Models\UserPermission::create(['user_id'=>$registrar->id,'module_id'=>\App\Models\Module::where('code','teaching_schedules')->value('id'),'can_view'=>true]);
        $this->actingAs($registrar)->get(route('teaching-schedules.index',['week'=>$data['teaching_date']]))->assertOk()
            ->assertSee('Luyện nói A1')->assertDontSee('id="newSchedule"', false)->assertDontSee('id="scheduleBulkForm"', false)
            ->assertDontSee('class="schedule-edit edit-schedule"', false)->assertDontSee('data-confirm="Xóa lịch dạy này?"', false);
        $this->post(route('teaching-schedules.store'),$data)->assertForbidden();
        $this->put(route('teaching-schedules.update',$schedule),$data)->assertForbidden();
        $this->delete(route('teaching-schedules.destroy',$schedule))->assertForbidden();
        $this->delete(route('teaching-schedules.bulk-destroy'),['ids'=>[$schedule->id],'week'=>$data['teaching_date']])->assertForbidden();
        $this->assertDatabaseHas('teaching_schedules',['id'=>$schedule->id]);
    }

    public function test_teachers_and_staff_can_opt_in_to_read_only_shared_view_then_return_to_own_view(): void
    {
        $data = $this->payload();
        $lesson = TeachingSchedule::create(array_replace($data, ['content' => 'Other teachers shared lesson']));
        TeachingSchedule::create(array_replace($data, ['teacher_user_id' => null, 'external_teacher_name' => 'Guest teacher', 'content' => 'Guest shared lesson']));
        foreach ([$this->account('teacher'), $this->account('staff')] as $viewer) {
            foreach (['table','calendar'] as $view) {
                $params = ['view'=>$view,'month'=>'2026-12','week'=>$data['teaching_date']];
                $this->actingAs($viewer)->get(route('teaching-schedules.personal',$params))->assertOk()->assertDontSee('Other teachers shared lesson')->assertDontSee('Guest shared lesson');
                $this->get(route('teaching-schedules.personal',$params+['all'=>1]))->assertOk()->assertSee('Other teachers shared lesson')->assertSee('Guest shared lesson')
                    ->assertSee('all=1')->assertDontSee('id="newSchedule"',false)->assertDontSee('id="scheduleBulkForm"',false)->assertDontSee('class="schedule-edit edit-schedule"',false)->assertViewHas('canManage',false);
                $this->get(route('teaching-schedules.personal',$params+['all'=>0]))->assertOk()->assertDontSee('Other teachers shared lesson');
            }
            $this->post(route('teaching-schedules.store'),$data+['all'=>1])->assertForbidden();
            $this->put(route('teaching-schedules.update',$lesson),$data+['all'=>1])->assertForbidden();
            $this->delete(route('teaching-schedules.destroy',$lesson),['all'=>1])->assertForbidden();
            $this->delete(route('teaching-schedules.bulk-destroy'),['all'=>1,'ids'=>[$lesson->id],'week'=>$data['teaching_date']])->assertForbidden();
        }
    }

    public function test_print_document_is_private_and_has_one_signature_after_table(): void
    {
        $data = $this->payload();
        TeachingSchedule::create($data);
        TeachingSchedule::create(array_replace($data, ['teacher_user_id'=>$this->account('teacher')->id, 'content'=>'Another teacher private lesson']));
        $response = $this->actingAs(User::findOrFail($data['teacher_user_id']))->get(route('teaching-schedules.personal.print',['week'=>$data['teaching_date']]));
        $response->assertOk()->assertSee('Luyện nói A1')->assertDontSee('Another teacher private lesson')->assertSee('PHÓ GIÁM ĐỐC')->assertSee('Lê Ngọc Trân');
        $this->assertSame(1, substr_count($response->getContent(),'PHÓ GIÁM ĐỐC'));
        $this->assertGreaterThan(strpos($response->getContent(),'</table>'),strpos($response->getContent(),'PHÓ GIÁM ĐỐC'));
        $response->assertSee('border:1px solid #000',false)->assertSee('background:#fff',false);
        $response->assertSee('font-family:"Times New Roman",Times,serif', false)->assertSee('font-size:12pt', false);
    }

    public function test_export_orders_dates_before_times_and_joins_matching_dates_without_rowspan(): void
    {
        $data = $this->payload();
        foreach ([
            ['teaching_date' => '2026-12-06', 'start_time' => '07:00', 'content' => 'Sunday lesson'],
            ['teaching_date' => '2026-11-30', 'start_time' => '19:00', 'content' => 'Monday evening'],
            ['teaching_date' => '2026-11-30', 'start_time' => '08:00', 'content' => 'Monday morning'],
            ['teaching_date' => '2026-12-02', 'start_time' => '09:00', 'content' => 'Wednesday lesson'],
        ] as $lesson) {
            TeachingSchedule::create(array_replace($data, $lesson));
        }
        $this->actingAs($this->account('staff', true));
        $response = $this->get(route('teaching-schedules.print', ['week' => '2026-12-06']));
        $response->assertOk()->assertSeeInOrder(['Monday morning', 'Monday evening', 'Wednesday lesson', 'Sunday lesson']);
        $html = $response->getContent();
        $this->assertStringContainsString('<td class="date date-open">30/11/2026</td>', $html);
        $this->assertStringContainsString('<td class="date date-continued"></td>', $html);
        $this->assertStringNotContainsString('rowspan=', $html);
        $this->assertSame(1, substr_count($html, '>30/11/2026</td>'));
        $this->assertSame(4, substr_count($html, '<td class="date'));
    }

    public function test_pdf_download_renders_real_multiple_page_pdf(): void
    {
        $data = $this->payload();
        for ($row=1;$row<=65;$row++) TeachingSchedule::create(array_replace($data,['content'=>'PDF lesson '.$row]));
        $response = $this->actingAs($this->account('staff',true))->get(route('teaching-schedules.pdf',['week'=>$data['teaching_date']]));
        $response->assertOk()->assertHeader('Content-Type','application/pdf')->assertHeader('Content-Disposition','attachment; filename="teaching-schedule-2026-11-30.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('TimesNewRoman', $response->getContent());
        $this->assertGreaterThan(1000, strlen($response->getContent()));
        // Verify the exported drawing commands, including every page where a
        // single date continues, rather than only checking the HTML styles.
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $response->getContent(), $streams);
        $tablePages = 0;
        foreach ($streams[1] as $stream) {
            $content = @gzuncompress($stream);
            if ($content === false || ! str_contains($content, 'BT ')) continue;
            if (! preg_match('/\bm [\d.]+ [\d.]+ l S/', $content)) continue;
            $tablePages++;
            $this->assertMatchesRegularExpression('/[\d.]+ [\d.]+ [\d.]+ [\d.]+ re S\s*$/', $content,
                'The table must have a closed outer border on every PDF page.');
        }
        $this->assertGreaterThan(1, $tablePages);
        file_put_contents(storage_path('logs/teaching-schedule-test.pdf'),$response->getContent());
    }

    public function test_publishing_sends_deduplicated_recipients_pdf_and_requested_signature(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $this->actingAs($this->account('staff',true));
        $data=$this->payload(); TeachingSchedule::create($data);
        $this->post(route('teaching-schedules.publish'), ['week'=>$data['teaching_date'],'recipients'=>"one@example.test; TWO@example.test\none@example.test,three@example.test"])->assertSessionHasNoErrors()->assertRedirect();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\TeachingSchedulePublished::class, function ($mail) {
            $this->assertCount(3,$mail->bcc);
            $this->assertTrue($mail->hasBcc('one@example.test'));
            $this->assertTrue($mail->hasBcc('two@example.test'));
            $this->assertStringStartsWith('%PDF-',$mail->pdfBytes);
            $html=$mail->render();
            foreach (['Dear Teachers,','Please find the teaching schedule enclosed for your reference.','Sincerely,','Lê Ngọc Trân','ngoctran.cm@bdu.edu.vn','0944094263','02903.552.177','Phân hiệu Cà Mau'] as $text) $this->assertStringContainsString($text,$html);
            $this->assertTrue($mail->hasAttachedData($mail->pdfBytes,$mail->pdfFilename,['mime'=>'application/pdf']));
            return true;
        });
        \Illuminate\Support\Facades\Mail::assertSentCount(1);
    }

    public function test_publish_denies_viewers_and_validates_emails_and_empty_schedule(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        foreach ([$this->account('teacher'),$this->account('staff')] as $viewer) {
            $this->actingAs($viewer)->post(route('teaching-schedules.publish'),['week'=>'2026-12-02','recipients'=>'one@example.test'])->assertForbidden();
        }
        $this->actingAs($this->account('staff',true));
        $this->post(route('teaching-schedules.publish'),['week'=>'2026-12-02','recipients'=>'broken-address'])->assertSessionHasErrors('recipients_list.0');
        $this->post(route('teaching-schedules.publish'),['week'=>'2026-12-02','recipients'=>'one@example.test'])->assertSessionHasErrors('recipients');
        \Illuminate\Support\Facades\Mail::assertNothingSent();
    }

    public function test_log_mailer_does_not_report_a_successful_publication(): void
    {
        config(['mail.default'=>'log']);
        $this->actingAs($this->account('staff',true));TeachingSchedule::create($this->payload());
        $this->post(route('teaching-schedules.publish'),['week'=>'2026-12-02','recipients'=>'one@example.test'])->assertSessionHasErrors('recipients')->assertSessionMissing('success');
    }

    public function test_missing_server_fonts_show_actionable_pdf_error_instead_of_500(): void
    {
        config(['teaching_schedules.font_directory' => storage_path('framework/testing-missing-fonts')]);
        $this->actingAs($this->account('staff', true));
        $parameters = ['week' => '2026-12-02', 'month' => '2026-12', 'view' => 'calendar'];
        $this->get(route('teaching-schedules.pdf', $parameters))
            ->assertStatus(422)->assertSee('times.ttf')->assertSee('timesbd.ttf')
            ->assertSee(route('teaching-schedules.index', $parameters));
        $this->getJson(route('teaching-schedules.pdf', $parameters))
            ->assertStatus(422)->assertJsonStructure(['message']);
    }

    public function test_missing_server_fonts_prevent_publication_without_sending_mail(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        config(['teaching_schedules.font_directory' => storage_path('framework/testing-missing-fonts')]);
        TeachingSchedule::create($this->payload());
        $this->actingAs($this->account('staff', true));
        $this->post(route('teaching-schedules.publish'), ['week' => '2026-12-02', 'recipients' => 'one@example.test'])
            ->assertRedirect()->assertSessionHasErrors('recipients')->assertSessionMissing('success');
        \Illuminate\Support\Facades\Mail::assertNothingSent();
    }
}
