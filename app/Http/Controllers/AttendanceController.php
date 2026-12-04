<?php

namespace App\Http\Controllers;

use App\Models\SystemSetting;
use App\Models\User;
use App\Support\AttendanceNetwork;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AttendanceController extends Controller
{
    public function detectNetwork(Request $request)
    {
        abort_unless($request->user()->allowed('attendance_management', 'view') && $request->user()->allowed('attendance_management', 'update'), 403);
        $ip = AttendanceNetwork::clientIp($request);
        $networks = json_decode(SystemSetting::valueOf('attendance_networks', '[]'), true) ?: [];
        return response()->json([
            'ip' => $ip,
            'allowed' => AttendanceNetwork::allowed($ip, $networks),
            'private' => $ip !== '' && \Symfony\Component\HttpFoundation\IpUtils::checkIp($ip, ['10.0.0.0/8','172.16.0.0/12','192.168.0.0/16','fc00::/7']),
        ])->header('Cache-Control', 'no-store, private');
    }
    public function clock(Request $request)
    {
        abort_unless($request->user()->allowed('attendance', 'view') && $request->user()->allowed('attendance', 'create'), 403);
        return view('attendance.clock', ['nextKind' => $this->nextKind($request->user()->id)]);
    }

    public function clockState(Request $request)
    {
        abort_unless($request->user()->allowed('attendance', 'view') && $request->user()->allowed('attendance', 'create'), 403);
        return response()->json(['next_kind' => $this->nextKind($request->user()->id)])
            ->header('Cache-Control', 'no-store, private');
    }

    private function nextKind(int $userId): string
    {
        $now = now();
        $schedule = DB::table('attendance_schedules')->where('user_id', $userId)
            ->where('work_date', $now->toDateString())->where('in_open', '<=', $now->format('H:i:s'))
            ->where('out_close', '>=', $now->format('H:i:s'))->orderByDesc('in_open')->first();
        if (! $schedule) return 'in';
        $marks = DB::table('attendance_punches')->where('schedule_id', $schedule->id)->pluck('kind');
        if (! $marks->contains('out') && $now->format('H:i:s') >= $schedule->out_open) return 'out';
        return $marks->contains('in') && ! $marks->contains('out') ? 'out' : 'in';
    }
    public function index(Request $request)
    {
        $request->validate(['month' => 'nullable|date_format:Y-m', 'user_id' => 'nullable|integer|exists:users,id']);
        $adminPage = $request->routeIs('attendance.admin');
        abort_unless($request->user()->allowed($adminPage ? 'attendance_management' : 'attendance', 'view'), 403);
        $userId = $adminPage ? $request->integer('user_id', $request->user()->id) : $request->user()->id;
        $month = Carbon::parse($request->input('month', now()->format('Y-m')).'-01');
        $schedules = DB::table('attendance_schedules')->where('user_id', $userId)
            ->whereBetween('work_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderBy('work_date')->orderBy('in_open')->get();
        $punches = DB::table('attendance_punches')->whereIn('schedule_id', $schedules->pluck('id'))->get()->groupBy('schedule_id');
        $credits = $schedules->groupBy('work_date')->map(fn ($rows) => min(1, $rows->sum(function ($row) use ($punches) {
            return ($punches->get($row->id, collect())->pluck('kind')->unique()->count() === 2) ? (float) $row->day_credit : 0;
        })));
        $networks = json_decode(SystemSetting::valueOf('attendance_networks', '[]'), true) ?: [];
        $ip = AttendanceNetwork::clientIp($request);

        return view('attendance.index', compact('adminPage', 'month', 'schedules', 'punches', 'credits', 'networks', 'ip', 'userId') + [
            'networkAllowed' => AttendanceNetwork::allowed($ip, $networks),
            'days' => CarbonPeriod::create($month, $month->copy()->endOfMonth()),
            'users' => $adminPage ? User::where('active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'shifts' => $adminPage ? DB::table('attendance_shifts')->orderBy('in_open')->get() : collect(),
        ]);
    }

    public function settings(Request $request)
    {
        abort_unless($request->user()->allowed('attendance_management', 'view') && $request->user()->allowed('attendance_management', 'update'), 403);
        $data = $request->validate([
            'networks' => 'required|string|max:5000',
            'shifts' => 'required|array|min:1|max:12',
            'shifts.*.id' => 'nullable|integer|distinct|exists:attendance_shifts,id',
            'shifts.*.name' => 'required|string|max:100',
            'shifts.*.in_open' => 'required|date_format:H:i',
            'shifts.*.in_close' => 'required|date_format:H:i',
            'shifts.*.out_open' => 'required|date_format:H:i',
            'shifts.*.out_close' => 'required|date_format:H:i',
            'shifts.*.day_credit' => 'required|numeric|min:0.01|max:1',
        ]);
        $networks = preg_split('/[\s,;]+/', trim($data['networks']), -1, PREG_SPLIT_NO_EMPTY);
        foreach ($networks as $network) {
            if (! AttendanceNetwork::valid($network)) throw ValidationException::withMessages(['networks' => "IP hoặc CIDR không hợp lệ: {$network}"]);
        }
        foreach ($data['shifts'] as $key => $shift) {
            if (! ($shift['in_open'] < $shift['in_close'] && $shift['in_close'] < $shift['out_open'] && $shift['out_open'] < $shift['out_close'])) {
                throw ValidationException::withMessages(["shifts.{$key}.in_open" => 'Giờ ca phải theo thứ tự: mở vào < đóng vào < mở ra < đóng ra, trong cùng ngày.']);
            }
        }
        DB::transaction(function () use ($data, $networks) {
            SystemSetting::updateOrCreate(['key' => 'attendance_networks'], ['value' => json_encode(array_values(array_unique($networks)))]);
            $ids = [];
            foreach ($data['shifts'] as $shift) {
                $id = $shift['id'] ?? null;
                unset($shift['id']);
                foreach (['in_open', 'out_open'] as $field) $shift[$field] .= ':00';
                foreach (['in_close', 'out_close'] as $field) $shift[$field] .= ':59';
                $shift['updated_at'] = now();
                if ($id) DB::table('attendance_shifts')->where('id', $id)->update($shift);
                else $id = DB::table('attendance_shifts')->insertGetId($shift + ['created_at' => now()]);
                $ids[] = $id;
            }
            DB::table('attendance_shifts')->whereNotIn('id', $ids)->delete();
        });
        return back()->with('success', 'Đã lưu mạng và ca chấm công. Đồng bộ lịch để áp dụng cho các ngày chưa chấm.');
    }

    public function sync(Request $request)
    {
        abort_unless($request->user()->allowed('attendance_management', 'view') && $request->user()->allowed('attendance_management', 'create'), 403);
        $data = $request->validate([
            'month' => 'required|date_format:Y-m', 'user_ids' => 'required|array|min:1',
            'user_ids.*' => ['required', 'integer', 'distinct', Rule::exists('users', 'id')->where('active', true)->whereNull('deleted_at')],
            'weekdays' => 'required|array|min:1', 'weekdays.*' => 'required|integer|between:1,7',
        ]);
        $month = Carbon::parse($data['month'].'-01');
        $shifts = DB::table('attendance_shifts')->get();
        if ($shifts->isEmpty()) throw ValidationException::withMessages(['month' => 'Hãy lưu ít nhất một ca chấm công trước.']);
        if ($month->copy()->endOfMonth()->isBefore(today()) || $month->isAfter(today()->addYear())) {
            throw ValidationException::withMessages(['month' => 'Chỉ đồng bộ tháng hiện tại hoặc trong 12 tháng tới.']);
        }
        $count = DB::transaction(function () use ($data, $month, $shifts) {
            $count = 0;
            // Lock users in a consistent order to serialize concurrent synchronizations.
            DB::table('users')->whereIn('id', $data['user_ids'])->orderBy('id')->lockForUpdate()->get();
            foreach (CarbonPeriod::create($month, $month->copy()->endOfMonth()) as $date) {
                if ($date->isBefore(today())) continue;
                foreach ($data['user_ids'] as $userId) {
                    $existing = DB::table('attendance_schedules')->where('user_id', $userId)->where('work_date', $date->toDateString())->lockForUpdate()->get();
                    foreach ($existing as $row) {
                        if (! DB::table('attendance_punches')->where('schedule_id', $row->id)->exists()) DB::table('attendance_schedules')->where('id', $row->id)->delete();
                    }
                    if (! in_array($date->isoWeekday(), array_map('intval', $data['weekdays']), true)) continue;
                    foreach ($shifts as $shift) {
                        $key = ['user_id' => $userId, 'work_date' => $date->toDateString(), 'shift_id' => $shift->id];
                        if (DB::table('attendance_schedules')->where($key)->exists()) continue;
                        DB::table('attendance_schedules')->insert($key + [
                            'name' => $shift->name, 'in_open' => $shift->in_open, 'in_close' => $shift->in_close,
                            'out_open' => $shift->out_open, 'out_close' => $shift->out_close, 'day_credit' => $shift->day_credit,
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                        $count++;
                    }
                }
            }
            return $count;
        });
        return back()->with('success', "Đã đồng bộ {$count} ca. Các ca đã có lượt chấm được giữ nguyên.");
    }

    public function autoPunch(Request $request)
    {
        abort_unless($request->user()->allowed('attendance', 'view') && $request->user()->allowed('attendance', 'create'), 403);
        $data = $request->validate(['kind' => ['required', Rule::in(['in', 'out'])]]);
        $kind = $data['kind'];
        $now = now();
        $today = DB::table('attendance_schedules')->where('user_id', $request->user()->id)
            ->where('work_date', $now->toDateString())->get();
        if ($today->isEmpty()) {
            throw ValidationException::withMessages(['schedule' => 'Hôm nay bạn chưa có lịch chấm công. Nhờ admin đồng bộ lịch cho tài khoản của bạn.']);
        }
        $matches = $today->filter(fn ($row) => $now->format('H:i:s') >= $row->{$kind.'_open'}
            && $now->format('H:i:s') <= $row->{$kind.'_close'});
        if ($matches->isEmpty()) {
            $windows = $today->map(fn ($row) => $row->name.': '.substr($row->{$kind.'_open'}, 0, 5).'–'.substr($row->{$kind.'_close'}, 0, 5))->implode('; ');
            throw ValidationException::withMessages(['time' => 'Hiện ngoài khung giờ '.($kind === 'in' ? 'Check in' : 'Check out').'. Lịch hôm nay: '.$windows]);
        }
        if ($matches->count() > 1) {
            throw ValidationException::withMessages(['schedule' => 'Có các ca trùng khung giờ. Nhờ admin điều chỉnh giờ ca và đồng bộ lại lịch.']);
        }
        $row = $matches->first();
        $message = ($kind === 'in' ? 'Check in' : 'Check out').' thành công · '.$row->name.' · '.$now->format('H:i:s');
        $response = $this->punch($request, $row->id)->with('success', $message);
        if ($request->expectsJson()) {
            $request->session()->forget('success');
            return response()->json(['message' => $message, 'next_kind' => $this->nextKind($request->user()->id)]);
        }
        return $response;
    }

    public function punch(Request $request, int $schedule)
    {
        abort_unless($request->user()->allowed('attendance', 'view') && $request->user()->allowed('attendance', 'create'), 403);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['in', 'out'])],
            'latitude' => 'required|numeric|between:-90,90', 'longitude' => 'required|numeric|between:-180,180',
            'accuracy' => 'required|numeric|min:0|max:1000000',
        ]);
        $ip = AttendanceNetwork::clientIp($request);
        $networks = json_decode(SystemSetting::valueOf('attendance_networks', '[]'), true) ?: [];
        if (! AttendanceNetwork::allowed($ip, $networks)) throw ValidationException::withMessages(['network' => 'Bạn chưa kết nối mạng được phép chấm công.']);
        DB::transaction(function () use ($request, $schedule, $data, $ip) {
            $row = DB::table('attendance_schedules')->where('id', $schedule)->lockForUpdate()->first();
            abort_unless($row && (int) $row->user_id === (int) $request->user()->id, 403);
            $now = now();
            $kind = $data['kind'];
            if ($row->work_date !== $now->toDateString() || $now->format('H:i:s') < $row->{$kind.'_open'} || $now->format('H:i:s') > $row->{$kind.'_close'}) {
                throw ValidationException::withMessages(['time' => 'Chưa đến hoặc đã hết khung giờ chấm công.']);
            }
            $existing = DB::table('attendance_punches')->where('schedule_id', $schedule)->pluck('kind');
            if ($existing->contains($kind)) throw ValidationException::withMessages(['kind' => 'Lượt chấm này đã được ghi nhận.']);
            DB::table('attendance_punches')->insert([
                'schedule_id' => $schedule, 'kind' => $kind, 'punched_at' => $now,
                'ip_address' => $ip, 'latitude' => $data['latitude'], 'longitude' => $data['longitude'],
                'accuracy' => $data['accuracy'], 'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]);
        });
        return back()->with('success', 'Đã ghi nhận chấm công, IP và vị trí.');
    }
}
