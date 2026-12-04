<?php

namespace App\Http\Controllers;

use App\Models\LanguageClass;
use App\Models\TeachingSchedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Mail\TeachingSchedulePublished;
use App\Support\TeachingSchedulePdf;
use App\Exceptions\TeachingSchedulePdfException;

class TeachingScheduleController extends Controller
{
    public function index(Request $request)
    {
        return view('teaching-schedules.index', $this->pageData($request, $request->routeIs('teaching-schedules.personal')));
    }

    private function pageData(Request $request, bool $personalPage): array
    {
        $request->validate(['week' => 'nullable|date_format:Y-m-d', 'month' => 'nullable|date_format:Y-m', 'view' => ['nullable', Rule::in(['table','calendar'])], 'teacher' => 'nullable|integer', 'teacher_name' => 'nullable|string|max:255', 'all' => 'nullable|boolean']);
        $viewMode = $request->input('view', 'table');
        $current = Carbon::parse($request->filled('month') ? $request->input('month').'-01' : $request->input('week', now()->toDateString()))->startOfMonth();
        $start = Carbon::parse($request->input('week', $current->isSameMonth(now()) ? now()->toDateString() : $current->toDateString()))->startOfWeek(Carbon::MONDAY);
        $canManage = ! $personalPage && $request->user()->isRegistrar();
        $showAll = ! $canManage && $request->boolean('all');
        $personalSchedule = ! $canManage && ! $showAll;
        $rangeStart = $viewMode === 'calendar' ? $current->copy()->startOfWeek(Carbon::MONDAY) : $start->copy();
        $rangeEnd = $viewMode === 'calendar' ? $current->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY) : $start->copy()->addDays(6);
        $schedules = TeachingSchedule::with(['languageClass', 'teacher'])
            ->whereDate('teaching_date', '>=', $rangeStart->toDateString())
            ->whereDate('teaching_date', '<=', $rangeEnd->toDateString())
            ->when($personalSchedule, fn ($q) => $q->where('teacher_user_id', $request->user()->id))
            ->when(! $personalSchedule && $request->filled('teacher'), fn ($q) => $q->where('teacher_user_id', $request->integer('teacher')))
            ->when(! $personalSchedule && $request->filled('teacher_name'), fn ($q) => $q->where(fn ($names) => $names
                ->whereHas('teacher', fn ($teacher) => $teacher->where('name', 'like', '%'.$request->string('teacher_name')->trim().'%'))
                ->orWhere('external_teacher_name', 'like', '%'.$request->string('teacher_name')->trim().'%')))
            ->orderBy('teaching_date')->orderBy('start_time')->orderBy('id')->get()->groupBy(fn ($item) => $item->teaching_date->toDateString());
        return [
            'start' => $start, 'schedules' => $schedules, 'canManage' => $canManage, 'personalSchedule' => $personalSchedule,
            'showAll' => $showAll,
            'viewMode' => $viewMode, 'current' => $current,
            'calendarDays' => collect(\Carbon\CarbonPeriod::create($rangeStart, $rangeEnd))->map(fn ($date) => Carbon::instance($date)),
            'indexRoute' => $personalPage ? 'teaching-schedules.personal' : 'teaching-schedules.index',
            'canCreate' => $canManage && $request->user()->allowed('teaching_schedules', 'create'),
            'canUpdate' => $canManage && $request->user()->allowed('teaching_schedules', 'update'),
            'canDelete' => $canManage && $request->user()->allowed('teaching_schedules', 'delete'),
            'canPublish' => $canManage && $request->user()->allowed('teaching_schedules', 'create'),
            'sessions' => TeachingSchedule::SESSIONS,
            'teachers' => User::instructors()->where('active', true)
                ->when($personalSchedule, fn ($q) => $q->whereKey($request->user()->id))
                ->orderBy('name')->get(),
            'classes' => $canManage ? LanguageClass::orderBy('name')->get() : collect(),
            'suggestions' => $canManage ? collect(['class_name', 'room', 'external_teacher_name'])->mapWithKeys(fn ($column) => [$column => TeachingSchedule::whereNotNull($column)->distinct()->orderBy($column)->pluck($column)]) : collect(),
        ];
    }

    public function printDocument(Request $request)
    {
        $data = $this->pageData($request, $request->routeIs('teaching-schedules.personal.*'));
        $data['pdf'] = false;
        return response()->view('teaching-schedules.document', $data)->header('Cache-Control', 'private, no-store');
    }

    public function downloadPdf(Request $request, TeachingSchedulePdf $pdf)
    {
        $data = $this->pageData($request, $request->routeIs('teaching-schedules.personal.*'));
        try {
            $bytes = $pdf->render($data);
        } catch (TeachingSchedulePdfException $exception) {
            report($exception);
            if ($request->expectsJson()) return response()->json(['message'=>$exception->getMessage()], 422);
            return response()->view('teaching-schedules.pdf-error', ['message'=>$exception->getMessage(), 'returnUrl'=>route($data['indexRoute'], $request->only(['week','month','view','teacher','teacher_name','all']))], 422)->header('Cache-Control', 'private, no-store');
        }
        return response($bytes)->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="'.$pdf->filename($data).'"')
            ->header('Cache-Control', 'private, no-store');
    }

    public function publish(Request $request, TeachingSchedulePdf $pdf)
    {
        abort_unless($request->user()->isRegistrar(), 403);
        $validated = $request->validate(['recipients' => 'required|string|max:10000']);
        $recipients = array_values(array_unique(array_map('strtolower', preg_split('/[\s,;]+/u', trim($validated['recipients']), -1, PREG_SPLIT_NO_EMPTY))));
        Validator::make(['recipients_list' => $recipients], [
            'recipients_list' => 'required|array|min:1|max:50', 'recipients_list.*' => 'required|email:rfc|max:254',
        ], ['recipients_list.*.email' => 'Danh sách có email không hợp lệ.', 'recipients_list.max' => 'Mỗi lần gửi tối đa 50 địa chỉ email.'])->validate();
        $data = $this->pageData($request, false);
        if ($data['schedules']->isEmpty()) throw ValidationException::withMessages(['recipients' => 'Chưa có lịch trong kỳ và bộ lọc đã chọn để phát hành.']);
        $transport = config('mail.mailers.'.config('mail.default').'.transport');
        if (! Mail::isFake() && in_array($transport, ['log','array',null], true)) {
            throw ValidationException::withMessages(['recipients' => 'Chưa cấu hình dịch vụ gửi email. Vui lòng cấu hình SMTP trước khi phát hành; bạn vẫn có thể tải PDF.']);
        }
        try {
            $attachment = $pdf->render($data);
        } catch (TeachingSchedulePdfException $exception) {
            report($exception);
            throw ValidationException::withMessages(['recipients'=>$exception->getMessage().' Chưa gửi email.']);
        }
        try {
            Mail::to(config('mail.from.address'))->bcc($recipients)->send(new TeachingSchedulePublished($attachment, $pdf->filename($data), $pdf->periodLabel($data)));
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withInput()->withErrors(['recipients' => 'Dịch vụ email báo lỗi hoặc chưa xác nhận gửi thành công. Vui lòng kiểm tra SMTP trước khi gửi lại.']);
        }
        return redirect()->route('teaching-schedules.index', $request->only(['week','month','view','teacher','teacher_name']))
            ->with('success', 'Đã gửi lịch dạy kèm PDF đến '.count($recipients).' địa chỉ email.');
    }

    public function store(Request $request)
    {
        return $this->save($request, new TeachingSchedule);
    }

    public function update(Request $request, TeachingSchedule $teachingSchedule)
    {
        return $this->save($request, $teachingSchedule);
    }

    private function save(Request $request, TeachingSchedule $schedule)
    {
        abort_unless($request->user()->isRegistrar(), 403);
        $request->merge(['teacher_type' => $request->input('teacher_type', 'account')]);
        $data = $request->validate([
            'teaching_date' => 'required|date_format:Y-m-d',
            'session' => ['required', Rule::in(array_keys(TeachingSchedule::SESSIONS))],
            'period_minutes' => ['required', Rule::in([30, 45])],
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'language_class_id' => ['nullable', Rule::exists('language_classes', 'id')->whereNull('deleted_at')],
            'class_name' => 'required_without:language_class_id|nullable|string|max:255',
            'teacher_type' => ['required', Rule::in(['account', 'external'])],
            'teacher_user_id' => ['exclude_unless:teacher_type,account', 'required', Rule::exists('users', 'id')->whereNull('deleted_at')],
            'external_teacher_name' => 'exclude_unless:teacher_type,external|required|string|max:255',
            'content' => 'required|string|max:255', 'room' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'repeat' => 'nullable|boolean',
            'repeat_until' => 'exclude_unless:repeat,1|required|date_format:Y-m-d|after_or_equal:teaching_date',
            'repeat_weekdays' => 'exclude_unless:repeat,1|required|array|min:1|max:7',
            'repeat_weekdays.*' => 'integer|min:1|max:7|distinct',
            'repeat_times' => 'exclude_unless:repeat,1|nullable|array:1,2,3,4,5,6,7',
            'repeat_times.*' => 'array:start_time,end_time,session',
            'repeat_times.*.start_time' => 'required|date_format:H:i',
            'repeat_times.*.end_time' => 'required|date_format:H:i',
            'repeat_times.*.session' => ['required', Rule::in(array_keys(TeachingSchedule::SESSIONS))],
        ]);
        $data['language_class_id'] = $data['language_class_id'] ?? null;
        $class = $data['language_class_id'] ? LanguageClass::findOrFail($data['language_class_id']) : null;
        $data['class_name'] = $class ? $class->code.' — '.$class->name : trim($data['class_name'] ?? '');
        if ($data['class_name'] === '') {
            throw ValidationException::withMessages(['class_name' => 'Vui lòng nhập tên lớp học.']);
        }
        $dates = [$data['teaching_date']];
        if ($request->boolean('repeat')) {
            if ($schedule->exists) {
                throw ValidationException::withMessages(['repeat' => 'Khi sửa chỉ cập nhật ngày này. Dùng Thêm lịch để tạo lịch lặp mới.']);
            }
            $first = Carbon::parse($data['teaching_date']);
            $last = Carbon::parse($data['repeat_until']);
            if ($first->diffInDays($last) > 365) {
                throw ValidationException::withMessages(['repeat_until' => 'Chọn khoảng lặp tối đa 1 năm.']);
            }
            $dates = [];
            for ($date = $first->copy(); $date->lte($last); $date->addDay()) {
                if (in_array($date->dayOfWeekIso, array_map('intval', $data['repeat_weekdays']), true)) $dates[] = $date->toDateString();
            }
            if (! $dates) throw ValidationException::withMessages(['repeat_weekdays' => 'Không có ngày phù hợp trong khoảng đã chọn.']);
        }
        $repeatTimes = $data['repeat_times'] ?? [];
        unset($data['repeat'], $data['repeat_until'], $data['repeat_weekdays'], $data['repeat_times']);
        $minutes = fn ($time) => ((int) substr($time, 0, 2)) * 60 + (int) substr($time, 3, 2);
        $duration = $minutes($data['end_time']) - $minutes($data['start_time']);
        if ($duration % (int) $data['period_minutes'] !== 0) {
            throw ValidationException::withMessages(['end_time' => 'Khoảng giờ cần chia hết cho thời lượng 30 hoặc 45 phút mỗi tiết.']);
        }
        $data['period_count'] = intdiv($duration, (int) $data['period_minutes']);
        $data['teacher_user_id'] = $data['teacher_type'] === 'account' ? $data['teacher_user_id'] : null;
        $data['external_teacher_name'] = $data['teacher_type'] === 'external' ? trim($data['external_teacher_name']) : null;
        if ($data['teacher_type'] === 'external' && $data['external_teacher_name'] === '') {
            throw ValidationException::withMessages(['external_teacher_name' => 'Vui lòng nhập tên giáo viên bên ngoài.']);
        }
        unset($data['teacher_type']);
        $data['start_period'] = 1;
        $data['end_period'] = $data['period_count'];
        $data['room'] = trim($data['room']);
        if ($data['room'] === '') {
            throw ValidationException::withMessages(['room' => 'Vui lòng nhập phòng học.']);
        }
        $occurrences = [];
        foreach ($dates as $date) {
            $iso = Carbon::parse($date)->dayOfWeekIso;
            $entry = array_replace($data, $repeatTimes[$iso] ?? [], ['teaching_date' => $date]);
            $entryDuration = $minutes($entry['end_time']) - $minutes($entry['start_time']);
            if ($entryDuration <= 0 || $entryDuration % (int) $entry['period_minutes'] !== 0) {
                throw ValidationException::withMessages(['repeat_times.'.$iso.'.end_time' => ($iso === 7 ? 'Chủ nhật' : 'Thứ '.($iso + 1)).': giờ kết thúc phải sau giờ bắt đầu và chia hết cho '.$entry['period_minutes'].' phút/tiết.']);
            }
            $entry['period_count'] = intdiv($entryDuration, (int) $entry['period_minutes']);
            $entry['end_period'] = $entry['period_count'];
            $occurrences[] = $entry;
        }
        DB::transaction(function () use ($data, $schedule, $occurrences) {
            // Serialize scheduling writes, including different teachers sharing a room.
            User::withTrashed()->orderBy('id')->lockForUpdate()->first(['id']);
            $teacher = $data['teacher_user_id'] ? User::findOrFail($data['teacher_user_id']) : null;
            if ($teacher && (! $teacher->active || ! $teacher->canTeach())) {
                throw ValidationException::withMessages(['teacher_user_id' => 'Chọn giáo viên đang hoạt động hoặc nhân viên kiêm giảng dạy.']);
            }
            foreach ($occurrences as $entry) {
                $data = $entry;
                $date = $entry['teaching_date'];
                $conflict = TeachingSchedule::whereDate('teaching_date', $date)
                    ->where(fn ($q) => $q
                        ->where(fn ($timed) => $timed->whereTime('start_time', '<', $data['end_time'].':00')->whereTime('end_time', '>', $data['start_time'].':00'))
                        ->orWhere(fn ($legacy) => $legacy->whereNull('start_time')->where('session', $data['session'])))
                    ->when($schedule->exists, fn ($q) => $q->where('id', '!=', $schedule->id))
                    ->where(fn ($q) => $q
                        ->when($data['teacher_user_id'], fn ($teacherQuery) => $teacherQuery->where('teacher_user_id', $data['teacher_user_id']),
                            fn ($externalQuery) => $externalQuery->whereRaw('LOWER(TRIM(external_teacher_name)) = ?', [mb_strtolower($data['external_teacher_name'])]))
                        ->when($data['language_class_id'], fn ($classQuery) => $classQuery->orWhere('language_class_id', $data['language_class_id']))
                        ->orWhereRaw('LOWER(TRIM(class_name)) = ?', [mb_strtolower($data['class_name'])])
                        ->orWhereRaw('LOWER(TRIM(room)) = ?', [mb_strtolower($data['room'])]))->exists();
                if ($conflict) {
                    throw ValidationException::withMessages(['start_time' => 'Ngày '.Carbon::parse($date)->format('d/m/Y').': trùng giờ của giáo viên, lớp hoặc phòng học (hoặc lịch cũ chưa có giờ trong cùng buổi). Chưa lưu lịch nào trong lần này.']);
                }
            }
            foreach ($occurrences as $entry) {
                $occurrence = $schedule->exists ? $schedule : new TeachingSchedule;
                $occurrence->fill($entry)->save();
            }
        });
        return redirect()->route('teaching-schedules.index', ['week' => $dates[0]])->with('success', 'Đã lưu '.count($dates).' lịch dạy.');
    }

    public function bulkDestroy(Request $request)
    {
        abort_unless($request->user()->isRegistrar(), 403);
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'required|integer|distinct|exists:teaching_schedules,id',
            'week' => 'required|date_format:Y-m-d',
            'teacher' => 'nullable|integer', 'teacher_name' => 'nullable|string|max:255',
        ]);
        $count = DB::transaction(fn () => TeachingSchedule::whereIn('id', $data['ids'])->delete());
        return redirect()->route('teaching-schedules.index', array_filter([
            'week' => $data['week'], 'teacher' => $data['teacher'] ?? null, 'teacher_name' => $data['teacher_name'] ?? null,
        ]))->with('success', 'Đã xóa '.$count.' lịch dạy đã chọn.');
    }

    public function destroy(Request $request, TeachingSchedule $teachingSchedule)
    {
        abort_unless($request->user()->isRegistrar(), 403);
        $date = $teachingSchedule->teaching_date->toDateString();
        $teachingSchedule->delete();
        return redirect()->route('teaching-schedules.index', ['week' => $date])->with('success', 'Đã xóa lịch dạy.');
    }
}
